<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjustarDiasVacacionRequest;
use App\Models\Estacion;
use App\Models\VacacionEstacionEnvio;
use App\Models\VacacionPlan;
use App\Services\Vacaciones\SeleccionVacacionService;
use App\Services\Vacaciones\VacacionEstacionService;
use App\Support\AlcanceEstacion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Bandeja de la selección: el personal de la estación para su jefe, las estaciones enviadas para Edificio y
 * la consulta de planes por estado.
 */
class VacacionRevisionController extends Controller
{
    private const ESTADOS = [VacacionPlan::ENVIADA, VacacionPlan::AUTORIZADA, VacacionPlan::BORRADOR, VacacionPlan::RECHAZADA];

    public function __construct(
        private readonly SeleccionVacacionService $seleccion,
        private readonly VacacionEstacionService $estaciones,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VacacionPlan::class);

        $anio = (int) config('vacaciones.anio_seleccion');
        $usuario = $request->user();
        $esZona = AlcanceEstacion::esTotal($usuario);
        $aCargo = AlcanceEstacion::estacionACargo($usuario);
        // La Zona revisa lo enviado por estación (arriba), no persona por persona.
        $disponibles = $esZona ? array_values(array_diff(self::ESTADOS, [VacacionPlan::ENVIADA])) : self::ESTADOS;
        $estado = in_array($request->query('estado'), $disponibles, true) ? (string) $request->query('estado') : $disponibles[0];
        $base = $this->visibles($anio, $esZona, AlcanceEstacion::estacionId($usuario));

        $conteos = (clone $base)->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->all();
        $planes = (clone $base)->with(['empleado:id,no_empleado,nombre_completo', 'estacion:id,nombre,orden', 'selecciones.periodo'])
            ->where('estado', $estado)->orderBy('estacion_id')->orderBy('id')->get();

        return view('vacaciones.seleccion.revision', [
            'planes' => $planes->groupBy(fn (VacacionPlan $p) => $p->estacion?->nombre ?? '—'),
            'anio' => $anio, 'estado' => $estado, 'conteos' => $conteos, 'esZona' => $esZona,
            'estados' => array_filter($disponibles, fn (string $e) => $e !== VacacionPlan::RECHAZADA || isset($conteos[$e])),
            // El jefe de estación ya ve a toda su gente en la tabla de arriba.
            'conBandeja' => $esZona || $aCargo === null,
            'aCargo' => $aCargo === null ? null : Estacion::query()->find($aCargo, ['id', 'nombre']),
            'padron' => $aCargo === null ? collect() : $this->estaciones->padron($aCargo, $anio),
            'envio' => $aCargo === null ? null : VacacionEstacionEnvio::query()->where(['anio' => $anio, 'estacion_id' => $aCargo])->first(),
            'envios' => $esZona ? $this->enviadas($anio) : collect(),
            // Estaciones donde ya no se ajustan días.
            'cerradas' => VacacionEstacionEnvio::query()->where('anio', $anio)
                ->whereIn('estado', [VacacionEstacionEnvio::EN_EDIFICIO, VacacionEstacionEnvio::VISTO_BUENO])->pluck('estacion_id')->all(),
            'puedeVistoBueno' => $usuario->can('vistoBueno', VacacionPlan::class),
        ]);
    }

    public function dias(AjustarDiasVacacionRequest $request, VacacionPlan $plan): RedirectResponse
    {
        if ($plan->estado === VacacionPlan::AUTORIZADA || ! $this->seleccion->estacionAbierta($plan)) {
            return back()->withErrors(['plan' => __('No se ajustan los días con la estación en Edificio o con visto bueno.')]);
        }

        // Si ya estaba enviada vuelve a borrador: hay que completar los días nuevos y enviarla otra vez.
        $this->seleccion->conEstacionAbierta($plan->anio, $plan->estacion_id, fn () => $plan->update([
            'dias_correspondientes' => $request->validated('dias'), 'estado' => VacacionPlan::BORRADOR, 'enviada_at' => null,
        ]));
        activity('vacaciones')->performedOn($plan)->causedBy($request->user())->withProperties(['dias' => $plan->dias_correspondientes])->log('días de vacaciones ajustados');

        return back()->with('status', __('Días ajustados.'));
    }

    /**
     * Planes que se listan por estado: la Zona, todos; una cuenta de estación, los de la suya.
     *
     * @return Builder<VacacionPlan>
     */
    private function visibles(int $anio, bool $esZona, ?int $estacionId): Builder
    {
        $base = VacacionPlan::query()->where('anio', $anio);

        if ($esZona) {
            return $base;
        }

        return $estacionId === null ? $base->whereRaw('1 = 0') : $base->where('estacion_id', $estacionId);
    }

    /**
     * Estaciones que el jefe ya mandó (pendientes, devueltas o con visto bueno), con su personal.
     *
     * @return Collection<int, array{envio: VacacionEstacionEnvio, padron: Collection<int, array<string, mixed>>}>
     */
    private function enviadas(int $anio): Collection
    {
        return VacacionEstacionEnvio::query()->with('estacion:id,nombre,orden')->where('anio', $anio)
            ->where('estado', '!=', VacacionEstacionEnvio::ABIERTA)->get()
            ->sortBy(fn (VacacionEstacionEnvio $e) => [$e->estado !== VacacionEstacionEnvio::EN_EDIFICIO, $e->estacion?->orden])
            ->map(fn (VacacionEstacionEnvio $e) => [
                'envio' => $e,
                'padron' => $e->estado === VacacionEstacionEnvio::EN_EDIFICIO ? $this->estaciones->padron($e->estacion_id, $anio) : collect(),
            ])->values();
    }
}
