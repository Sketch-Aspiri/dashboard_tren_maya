<?php

namespace App\Services\Vacaciones;

use App\Enums\EmpleadoEstatus;
use App\Models\Empleado;
use App\Models\Estacion;
use App\Models\User;
use App\Models\VacacionEstacionEnvio;
use App\Models\VacacionPlan;
use App\Services\Ecosistema\AvisosEcosistema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Selección de vacaciones por estación: el jefe carga a quien no pudo entrar y envía la estación completa;
 * Edificio da el visto bueno (autoriza los planes) o la devuelve. No escribe el rol vigente: la aprobación
 * de Coordinación Central es fuera del sistema.
 */
final class VacacionEstacionService
{
    public function __construct(
        private readonly SeleccionVacacionService $seleccion,
        private readonly AvisosEcosistema $avisos,
    ) {}

    /**
     * Personal activo de la estación con su selección del año. `lista` indica que ya no falta nada de esa persona.
     *
     * @return Collection<int, array{empleado: Empleado, plan: VacacionPlan|null, lista: bool}>
     */
    public function padron(int $estacionId, int $anio): Collection
    {
        $empleados = Empleado::query()->where('estacion_id', $estacionId)->where('estatus', EmpleadoEstatus::Activo)->orderBy('nombre_completo')->get();
        $planes = VacacionPlan::query()->with('selecciones.periodo')->where('anio', $anio)
            ->whereIn('empleado_id', $empleados->modelKeys())->get()->keyBy('empleado_id');

        return $empleados->map(function (Empleado $empleado) use ($planes, $estacionId) {
            $plan = $planes->get($empleado->id);

            return ['empleado' => $empleado, 'plan' => $plan, 'lista' => $plan !== null && $this->lista($plan, $estacionId)];
        });
    }

    /**
     * El jefe guarda y envía la selección de una persona; reemplaza la que hubiera. Todo o nada: si no
     * cumple las reglas, la selección anterior queda como estaba.
     *
     * @param  array<int|string, int|string|null>  $porTrimestre
     */
    public function cargar(User $jefe, Empleado $empleado, array $porTrimestre): VacacionPlan
    {
        $plan = $this->seleccion->planDe($empleado, $this->anio());

        return $this->seleccion->conEstacionAbierta($plan->anio, $plan->estacion_id, function () use ($plan, $jefe, $empleado, $porTrimestre) {
            $plan = $this->bloquearSinVistoBueno($plan);

            if ($plan->estado === VacacionPlan::ENVIADA) {
                $plan->update(['estado' => VacacionPlan::BORRADOR, 'enviada_at' => null]);
            }

            $this->seleccion->guardar($plan, $porTrimestre);
            $plan = $this->seleccion->enviar($plan->fresh(), $jefe);

            activity('vacaciones')->performedOn($plan)->causedBy($jefe)->withProperties(['empleado_id' => $empleado->id])->log('selección cargada por el jefe de estación');

            return $plan;
        });
    }

    /** Marca (o desmarca) a una persona que este año no toma vacaciones, para poder enviar la estación. */
    public function marcarSinVacaciones(User $jefe, Empleado $empleado, bool $sin): VacacionPlan
    {
        $plan = $this->seleccion->planDe($empleado, $this->anio());

        return $this->seleccion->conEstacionAbierta($plan->anio, $plan->estacion_id, function () use ($plan, $jefe, $empleado, $sin) {
            $plan = $this->bloquearSinVistoBueno($plan);

            if (! $sin && ! $plan->sin_vacaciones) {
                return $plan;
            }

            if ($sin) {
                $plan->selecciones()->delete();
                $plan->update([
                    'sin_vacaciones' => true, 'estado' => VacacionPlan::BORRADOR, 'enviada_at' => null,
                    'cargada_por' => $jefe->id, 'comentario' => null, 'resuelta_por' => null, 'resuelta_at' => null,
                ]);
            } else {
                $plan->update(['sin_vacaciones' => false, 'cargada_por' => null]);
            }

            activity('vacaciones')->performedOn($plan)->causedBy($jefe)->withProperties(['sin_vacaciones' => $sin, 'empleado_id' => $empleado->id])
                ->log($sin ? 'marcada sin vacaciones por el jefe' : 'se quitó la marca de sin vacaciones');

            return $plan;
        });
    }

    public function enviar(User $jefe, int $estacionId): VacacionEstacionEnvio
    {
        $anio = $this->anio();

        $envio = $this->seleccion->conEstacionAbierta($anio, $estacionId, function (VacacionEstacionEnvio $envio) use ($jefe, $anio, $estacionId) {
            $this->exigirCompleta($estacionId, $anio);

            $envio->update([
                'estado' => VacacionEstacionEnvio::EN_EDIFICIO, 'enviada_por' => $jefe->id, 'enviada_at' => now(),
                'comentario' => null, 'resuelta_por' => null, 'resuelta_at' => null,
            ]);
            activity('vacaciones')->performedOn($envio)->causedBy($jefe)->log('estación enviada a Edificio');

            return $envio;
        });

        $this->avisos->vacacionEstacionEnviada($envio->load('estacion:id,nombre'));

        return $envio;
    }

    public function vistoBueno(Estacion $estacion, User $usuario, ?string $comentario): VacacionEstacionEnvio
    {
        $anio = $this->anio();

        [$envio, $planes] = DB::transaction(function () use ($estacion, $usuario, $comentario, $anio) {
            $envio = $this->envioEnEdificio($estacion, $anio);
            $this->exigirCompleta($estacion->id, $anio);

            $planes = VacacionPlan::query()->where(['anio' => $anio, 'estacion_id' => $estacion->id, 'estado' => VacacionPlan::ENVIADA])
                ->whereHas('empleado', fn ($q) => $q->where('estatus', EmpleadoEstatus::Activo))->lockForUpdate()->get();
            $resolucion = ['resuelta_por' => $usuario->id, 'resuelta_at' => now(), 'comentario' => $comentario];

            foreach ($planes as $plan) {
                $plan->update(['estado' => VacacionPlan::AUTORIZADA] + $resolucion);
                activity('vacaciones')->performedOn($plan)->causedBy($usuario)->withProperties(['estado' => $plan->estado])->log('selección de vacaciones autorizada');
            }

            $envio->update(['estado' => VacacionEstacionEnvio::VISTO_BUENO] + $resolucion);
            activity('vacaciones')->performedOn($envio)->causedBy($usuario)->log('visto bueno de la estación');

            return [$envio, $planes];
        });

        // Los avisos salen cuando todo quedó guardado.
        $planes->each(fn (VacacionPlan $plan) => $this->avisos->vacacionPlanResuelto($plan));
        $this->avisos->vacacionEstacionResuelta($envio->load('estacion:id,nombre'));

        return $envio;
    }

    /** Regresa la estación al jefe. Las selecciones se conservan: solo corrige las que haga falta y reenvía. */
    public function devolver(Estacion $estacion, User $usuario, string $comentario): VacacionEstacionEnvio
    {
        $anio = $this->anio();

        $envio = DB::transaction(function () use ($estacion, $usuario, $comentario, $anio) {
            $envio = $this->envioEnEdificio($estacion, $anio);
            $envio->update([
                'estado' => VacacionEstacionEnvio::DEVUELTA, 'resuelta_por' => $usuario->id, 'resuelta_at' => now(), 'comentario' => $comentario,
            ]);
            activity('vacaciones')->performedOn($envio)->causedBy($usuario)->log('selección de la estación devuelta');

            return $envio;
        });

        $this->avisos->vacacionEstacionResuelta($envio->load('estacion:id,nombre'));

        return $envio;
    }

    private function anio(): int
    {
        return (int) config('vacaciones.anio_seleccion');
    }

    private function lista(VacacionPlan $plan, int $estacionId): bool
    {
        return $plan->estado === VacacionPlan::AUTORIZADA
            || ($plan->estacion_id === $estacionId && ($plan->estado === VacacionPlan::ENVIADA || $plan->sin_vacaciones));
    }

    private function exigirCompleta(int $estacionId, int $anio): void
    {
        $padron = $this->padron($estacionId, $anio);

        if ($padron->isEmpty()) {
            throw ValidationException::withMessages(['estacion' => __('La estación no tiene personal activo.')]);
        }

        $faltan = $padron->reject(fn (array $fila) => $fila['lista'])->map(fn (array $fila) => $fila['empleado']->nombre_completo);

        if ($faltan->isNotEmpty()) {
            throw ValidationException::withMessages(['estacion' => __('Falta la selección de :n persona(s): :nombres.', [
                'n' => $faltan->count(),
                'nombres' => $faltan->take(5)->join(', ').($faltan->count() > 5 ? '…' : ''),
            ])]);
        }
    }

    private function bloquearSinVistoBueno(VacacionPlan $plan): VacacionPlan
    {
        $plan = VacacionPlan::query()->lockForUpdate()->findOrFail($plan->id);

        if ($plan->estado === VacacionPlan::AUTORIZADA) {
            throw ValidationException::withMessages(['plan' => __('Esa selección ya tiene el visto bueno.')]);
        }

        return $plan;
    }

    private function envioEnEdificio(Estacion $estacion, int $anio): VacacionEstacionEnvio
    {
        $envio = VacacionEstacionEnvio::query()->where(['anio' => $anio, 'estacion_id' => $estacion->id])->lockForUpdate()->first();

        if ($envio === null || $envio->estado !== VacacionEstacionEnvio::EN_EDIFICIO) {
            throw ValidationException::withMessages(['estacion' => __('Esta estación no está pendiente de visto bueno.')]);
        }

        return $envio;
    }
}
