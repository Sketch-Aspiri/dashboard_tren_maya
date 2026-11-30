<?php

namespace App\Services\Vacaciones;

use App\Models\VacacionDiaInhabil;
use App\Models\VacacionPeriodo;
use App\Models\VacacionPlan;
use App\Models\VacacionSeleccion;
use App\Models\VacacionTramo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Quién está de vacaciones en una semana (lunes a domingo), quién sale y quién entra. Junta el rol
 * vigente (con los cambios ya autorizados) y las selecciones autorizadas.
 *
 * "Entra" es el día en que la persona se presenta: en el rol, un Término en lunes (rango de lunes a
 * lunes) ya es ese día; en cualquier otro caso es el siguiente día hábil después del Término. Los
 * periodos del catálogo siempre terminan en su último día de vacaciones. Dos periodos seguidos de la
 * misma persona se unen para no reportar una entrada y salida que no ocurre.
 */
final class VacacionSemanaService
{
    /** Margen hacia atrás para encontrar a quien terminó antes y se presenta esta semana. */
    private const DIAS_ATRAS = 14;

    /**
     * @param  int|null  $soloEstacion  restringe a una estación (cuentas Estación)
     * @return array{lunes: CarbonImmutable, domingo: CarbonImmutable, dias: list<array{fecha: CarbonImmutable, inhabil: string|null}>, personas: Collection<int, array<string, mixed>>, salen: Collection<int, array<string, mixed>>, entran: Collection<int, array<string, mixed>>}
     */
    public function semana(CarbonImmutable $fecha, ?int $soloEstacion = null): array
    {
        $lunes = CarbonImmutable::parse($fecha->toDateString())->startOfWeek(CarbonImmutable::MONDAY);
        $domingo = $lunes->addDays(6);
        $desde = $lunes->subDays(self::DIAS_ATRAS);

        $inhabiles = VacacionDiaInhabil::query()
            ->whereBetween('fecha', [$desde->toDateString(), $domingo->addDays(31)->toDateString()])
            ->get(['fecha', 'nombre'])
            ->mapWithKeys(fn (VacacionDiaInhabil $d) => [substr((string) $d->getRawOriginal('fecha'), 0, 10) => (string) $d->nombre])
            ->all();

        $periodos = $this->delRol($desde, $domingo, $soloEstacion, $inhabiles)
            ->concat($this->deSelecciones($desde, $domingo, $soloEstacion, $inhabiles))
            ->groupBy('clave')
            ->flatMap(fn (Collection $grupo) => $this->unir($grupo, $inhabiles))
            // Solo lo que toca la semana: está fuera algún día de ella o se presenta en ella.
            ->filter(fn (array $p) => $p['sale']->lte($domingo) && $p['entra']->gte($lunes))
            ->sortBy(fn (array $p) => sprintf('%03d|%s|%s|%s', $p['orden'], $p['estacion'], $p['nombre'], $p['sale']->toDateString()))
            ->values();

        $dias = [];

        for ($d = $lunes; $d->lte($domingo); $d = $d->addDay()) {
            $dias[] = ['fecha' => $d, 'inhabil' => $inhabiles[$d->toDateString()] ?? null];
        }

        // Una fila por persona en el calendario, con la marca de cada día.
        $personas = $periodos->groupBy('clave')->map(fn (Collection $grupo) => [
            ...$grupo->first(),
            'marcas' => array_map(fn (array $dia) => $this->marca($grupo, $dia['fecha'], $inhabiles), $dias),
        ])->values();

        $enLaSemana = fn (CarbonImmutable $f) => $f->betweenIncluded($lunes, $domingo);
        $porFecha = fn (string $campo) => fn (array $p) => sprintf('%s|%03d|%s', $p[$campo]->toDateString(), $p['orden'], $p['nombre']);

        return [
            'lunes' => $lunes,
            'domingo' => $domingo,
            'dias' => $dias,
            'personas' => $personas,
            'salen' => $periodos->filter(fn (array $p) => $enLaSemana($p['sale']))->sortBy($porFecha('sale'))->values(),
            'entran' => $periodos->filter(fn (array $p) => $enLaSemana($p['entra']))->sortBy($porFecha('entra'))->values(),
        ];
    }

    /**
     * @param  array<string, string>  $inhabiles
     * @return Collection<int, array<string, mixed>>
     */
    private function delRol(CarbonImmutable $desde, CarbonImmutable $domingo, ?int $soloEstacion, array $inhabiles): Collection
    {
        return VacacionTramo::query()
            ->with(['persona', 'estacion:id,nombre,orden'])
            ->whereIn('periodo_id', VacacionPeriodo::query()->where('estado', VacacionPeriodo::VIGENTE)->select('id'))
            ->when($soloEstacion !== null, fn ($q) => $q->where('estacion_id', $soloEstacion))
            ->whereNotNull('inicio')->whereNotNull('fin')
            ->where('inicio', '<=', $domingo->toDateString())
            ->where('fin', '>=', $desde->toDateString())
            ->get()
            ->toBase()
            ->map(function (VacacionTramo $t) use ($inhabiles) {
                $inicio = CarbonImmutable::parse($t->inicio->toDateString());
                $fin = CarbonImmutable::parse($t->fin->toDateString());
                $presentaEseDia = $fin->isMonday() && $fin->gt($inicio);

                return $this->periodo(
                    (string) $t->persona->no_empleado,
                    (string) $t->persona->nombre,
                    (string) $t->persona->puesto,
                    $t->estacion?->nombre,
                    $t->estacion?->orden,
                    $this->habilDesde($inicio, $inhabiles),
                    $this->habilDesde($presentaEseDia ? $fin : $fin->addDay(), $inhabiles),
                );
            });
    }

    /**
     * @param  array<string, string>  $inhabiles
     * @return Collection<int, array<string, mixed>>
     */
    private function deSelecciones(CarbonImmutable $desde, CarbonImmutable $domingo, ?int $soloEstacion, array $inhabiles): Collection
    {
        return VacacionSeleccion::query()
            ->with(['periodo', 'plan.empleado:id,no_empleado,nombre_completo', 'plan.estacion:id,nombre,orden'])
            ->whereHas('periodo', fn ($q) => $q->where('inicio', '<=', $domingo->toDateString())->where('fin', '>=', $desde->toDateString()))
            ->whereHas('plan', fn ($q) => $q->where('estado', VacacionPlan::AUTORIZADA)
                ->when($soloEstacion !== null, fn ($q) => $q->where('estacion_id', $soloEstacion)))
            ->get()
            ->toBase()
            ->map(fn (VacacionSeleccion $s) => $this->periodo(
                (string) $s->plan->empleado?->no_empleado,
                (string) $s->plan->empleado?->nombre_completo,
                '',
                $s->plan->estacion?->nombre,
                $s->plan->estacion?->orden,
                $this->habilDesde(CarbonImmutable::parse($s->periodo->inicio->toDateString()), $inhabiles),
                $this->habilDesde(CarbonImmutable::parse($s->periodo->fin->toDateString())->addDay(), $inhabiles),
            ));
    }

    /**
     * @return array<string, mixed>
     */
    private function periodo(string $numero, string $nombre, string $puesto, ?string $estacion, ?int $orden, CarbonImmutable $sale, CarbonImmutable $entra): array
    {
        return [
            'clave' => $numero !== '' ? $numero : $nombre,
            'no_empleado' => $numero,
            'nombre' => $nombre,
            'puesto' => $puesto,
            'estacion' => $estacion ?? __('Sin estación reconocida'),
            'orden' => $orden ?? 999,
            'sale' => $sale,
            'entra' => $entra,
        ];
    }

    /**
     * Une los periodos de una persona que se enciman o van seguidos y cuenta sus días hábiles.
     *
     * @param  Collection<int, array<string, mixed>>  $grupo
     * @param  array<string, string>  $inhabiles
     * @return list<array<string, mixed>>
     */
    private function unir(Collection $grupo, array $inhabiles): array
    {
        $unidos = [];

        foreach ($grupo->sortBy(fn (array $p) => $p['sale']->toDateString()) as $periodo) {
            $ultimo = array_key_last($unidos);

            if ($ultimo !== null && $periodo['sale']->lte($unidos[$ultimo]['entra'])) {
                $unidos[$ultimo]['entra'] = $unidos[$ultimo]['entra']->max($periodo['entra']);
                $unidos[$ultimo]['puesto'] = $unidos[$ultimo]['puesto'] ?: $periodo['puesto'];

                continue;
            }

            $unidos[] = $periodo;
        }

        return array_map(function (array $p) use ($inhabiles) {
            $p['dias'] = 0;

            for ($d = $p['sale']; $d->lt($p['entra']); $d = $d->addDay()) {
                $p['dias'] += $this->esHabil($d, $inhabiles) ? 1 : 0;
            }

            return $p;
        }, $unidos);
    }

    /**
     * Qué pasa con la persona ese día: sale, entra, está de vacaciones o nada.
     *
     * @param  Collection<int, array<string, mixed>>  $periodos
     * @param  array<string, string>  $inhabiles
     */
    private function marca(Collection $periodos, CarbonImmutable $dia, array $inhabiles): ?string
    {
        foreach ($periodos as $p) {
            if ($dia->isSameDay($p['sale'])) {
                return 'sale';
            }

            if ($dia->isSameDay($p['entra'])) {
                return 'entra';
            }

            if ($dia->gt($p['sale']) && $dia->lt($p['entra']) && $this->esHabil($dia, $inhabiles)) {
                return 'vacaciones';
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $inhabiles
     */
    private function esHabil(CarbonImmutable $dia, array $inhabiles): bool
    {
        return ! $dia->isWeekend() && ! isset($inhabiles[$dia->toDateString()]);
    }

    /**
     * Ese día si es hábil; si no, el siguiente que lo sea.
     *
     * @param  array<string, string>  $inhabiles
     */
    private function habilDesde(CarbonImmutable $dia, array $inhabiles): CarbonImmutable
    {
        while (! $this->esHabil($dia, $inhabiles)) {
            $dia = $dia->addDay();
        }

        return $dia;
    }
}
