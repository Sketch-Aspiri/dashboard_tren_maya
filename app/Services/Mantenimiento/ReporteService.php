<?php

namespace App\Services\Mantenimiento;

use App\Models\Estacion;
use App\Models\MantenimientoEvidencia;
use App\Models\MantenimientoReporte;
use App\Models\User;
use App\Services\Ecosistema\ActividadesEcosistema;
use App\Services\Ecosistema\AvisosEcosistema;
use App\Support\Roles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Reportes de falla: alta, seguimiento, fotos y envío a Tickets. */
final class ReporteService
{
    public function __construct(
        private readonly EstadoService $estados,
        private readonly AvisosEcosistema $avisos,
        private readonly ActividadesEcosistema $actividades,
    ) {}

    /**
     * @param  array<string, mixed>  $datos  Salida validada de GuardarReporteMantenimientoRequest.
     * @param  list<UploadedFile>  $fotos
     */
    public function crear(Estacion $estacion, array $datos, array $fotos, User $user): MantenimientoReporte
    {
        $reporte = DB::transaction(function () use ($estacion, $datos, $fotos, $user) {
            $reporte = MantenimientoReporte::query()->create(
                array_intersect_key($datos, array_flip(['equipo', 'anomalia', 'area', 'requerimiento', 'objetivo', 'prioridad']))
                + ['estacion_id' => $estacion->id, 'estado' => MantenimientoReporte::ABIERTO, 'reportado_por' => $user->id],
            );

            $this->estados->fijarEstatus($estacion, $reporte->equipo, $datos['estatus_equipo'], $user);

            foreach ($fotos as $foto) {
                $this->guardarFoto($reporte, $foto, null, $user);
            }

            return $reporte;
        });

        $this->avisos->mantenimientoReportado($reporte->load('estacion:id,nombre'), $user);

        return $reporte;
    }

    /**
     * Estados a los que la persona puede pasar el reporte.
     *
     * @return array<string, string> estado => texto de la acción
     */
    public function transiciones(MantenimientoReporte $reporte, User $user): array
    {
        $zona = $user->hasAnyRole(Roles::ZONA);
        $propia = $user->estacionPropiaId() === $reporte->estacion_id;
        $opciones = [];

        if ($reporte->estado === MantenimientoReporte::ABIERTO) {
            $opciones[MantenimientoReporte::EN_PROCESO] = __('Pasar a en proceso');
        }

        if ($propia && in_array($reporte->estado, [MantenimientoReporte::ABIERTO, MantenimientoReporte::EN_PROCESO], true)) {
            $opciones[MantenimientoReporte::POR_CONFIRMAR] = __('Ya se atendió (falta que la Zona confirme)');
        }

        if ($zona && $reporte->estaAbierto()) {
            $opciones[MantenimientoReporte::ATENDIDO] = __('Cerrar como atendido');
        }

        if ($zona && in_array($reporte->estado, [MantenimientoReporte::POR_CONFIRMAR, MantenimientoReporte::ATENDIDO], true)) {
            $opciones[MantenimientoReporte::ABIERTO] = __('Reabrir');
        }

        return $opciones;
    }

    /**
     * Nota de seguimiento, con cambio opcional de estado o de prioridad.
     *
     * @param  array{texto?: string|null, estado?: string|null, prioridad?: string|null}  $datos
     */
    public function seguir(MantenimientoReporte $reporte, array $datos, User $user): MantenimientoReporte
    {
        $reporte = DB::transaction(function () use ($reporte, $datos, $user) {
            $reporte = MantenimientoReporte::query()->lockForUpdate()->findOrFail($reporte->id);
            $texto = $datos['texto'] ?? null;
            $estado = $datos['estado'] ?? null;
            $prioridad = ($datos['prioridad'] ?? null) === $reporte->prioridad ? null : ($datos['prioridad'] ?? null);

            if ($estado !== null && ! array_key_exists($estado, $this->transiciones($reporte, $user))) {
                throw ValidationException::withMessages(['estado' => __('Ese cambio no está disponible; revisa el estado actual del reporte.')]);
            }

            if ($texto === null && $estado === null && $prioridad === null) {
                throw ValidationException::withMessages(['texto' => __('Escribe un avance o elige un cambio.')]);
            }

            $reporte->avances()->create(['user_id' => $user->id, 'texto' => $texto, 'estado' => $estado, 'prioridad' => $prioridad]);
            $cambios = array_filter(['estado' => $estado, 'prioridad' => $prioridad]);

            if ($estado !== null) {
                $cerrado = $estado === MantenimientoReporte::ATENDIDO;
                $cambios += ['cerrado_por' => $cerrado ? $user->id : null, 'cerrado_at' => $cerrado ? now() : null];
            }

            $reporte->update($cambios);
            activity('mantenimiento')->performedOn($reporte)->causedBy($user)->log('seguimiento agregado');

            return $reporte;
        });

        $this->avisos->mantenimientoActualizado($reporte->load('estacion:id,nombre'), $user);

        return $reporte;
    }

    public function agregarFoto(MantenimientoReporte $reporte, UploadedFile $foto, ?string $pie, User $user): MantenimientoEvidencia
    {
        return DB::transaction(function () use ($reporte, $foto, $pie, $user) {
            $reporte = MantenimientoReporte::query()->lockForUpdate()->findOrFail($reporte->id);

            if ($reporte->evidencias()->count() >= (int) config('mantenimiento.max_evidencias')) {
                throw ValidationException::withMessages(['foto' => __('El reporte ya tiene el máximo de :n fotos.', ['n' => config('mantenimiento.max_evidencias')])]);
            }

            return $this->guardarFoto($reporte, $foto, $pie, $user);
        });
    }

    public function quitarFoto(MantenimientoEvidencia $evidencia, User $user): void
    {
        activity('mantenimiento')->performedOn($evidencia->reporte)->causedBy($user)->withProperties(['nombre' => $evidencia->nombre])->log('foto eliminada');
        $evidencia->delete();
        Storage::disk('local')->delete($evidencia->ruta);
    }

    /** Pide a Tickets la actividad del reporte (una sola vez; el `ref` evita duplicados aunque se reintente). */
    public function enviarATickets(MantenimientoReporte $reporte, User $user): void
    {
        $error = match (true) {
            ! $reporte->estaAbierto() => __('El reporte ya está atendido.'),
            $reporte->vinculosTickets()->exists() => __('Este reporte ya tiene actividad en Tickets.'),
            // Sin folio (p. ej. Tickets sin equipo configurado) se permite reintentar pasada una hora.
            $reporte->tickets_enviado_at !== null && $reporte->tickets_enviado_at->gt(now()->subHour()) => __('Este reporte se mandó a Tickets hace poco; espera el folio.'),
            ! $this->actividades->disponible('mantenimiento_reporte') => __('Tickets no está disponible para este evento.'),
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['tickets' => $error]);
        }

        $this->actividades->mantenimientoReporte($reporte);
        $reporte->update(['tickets_enviado_at' => now()]);
        activity('mantenimiento')->performedOn($reporte)->causedBy($user)->log('enviado a Tickets');
    }

    /**
     * Reportes filtrados: primero los abiertos, por prioridad y del más antiguo al más nuevo. Sin filtro de
     * estado salen los que no están atendidos.
     *
     * @param  array{estacion?: int|string|null, equipo?: string|null, grupo?: string|null, coordinacion?: string|null, prioridad?: string|null, estado?: string|null}  $filtros
     * @return Collection<int, MantenimientoReporte>
     */
    public function listar(array $filtros, ?int $soloEstacion = null): Collection
    {
        $equipos = collect(Catalogo::equipos())
            ->when($filtros['grupo'] ?? null, fn ($c, $grupo) => $c->where('grupo', $grupo))
            ->when($filtros['coordinacion'] ?? null, fn ($c, $coord) => $c->filter(fn (array $e) => in_array($coord, $e['coordinaciones'], true)))
            ->keys();
        $estado = $filtros['estado'] ?? 'abiertos';
        $orden = array_keys(MantenimientoReporte::PRIORIDADES);

        return MantenimientoReporte::query()->with(['estacion:id,nombre,orden', 'vinculosTickets'])->withCount('evidencias')
            ->when($soloEstacion ?? ($filtros['estacion'] ?? null), fn ($q, $id) => $q->where('estacion_id', $id))
            ->whereIn('equipo', $equipos)
            ->when($filtros['equipo'] ?? null, fn ($q, $equipo) => $q->where('equipo', $equipo))
            ->when($filtros['prioridad'] ?? null, fn ($q, $prioridad) => $q->where('prioridad', $prioridad))
            ->when($estado === 'abiertos', fn ($q) => $q->where('estado', '!=', MantenimientoReporte::ATENDIDO))
            ->when(isset(MantenimientoReporte::ESTADOS[$estado]), fn ($q) => $q->where('estado', $estado))
            ->get()
            ->sortBy(fn (MantenimientoReporte $r) => sprintf('%d%d%s%010d', $r->estaAbierto() ? 0 : 1, array_search($r->prioridad, $orden, true), $r->created_at->format('YmdHis'), $r->id))
            ->values();
    }

    private function guardarFoto(MantenimientoReporte $reporte, UploadedFile $foto, ?string $pie, User $user): MantenimientoEvidencia
    {
        $evidencia = $reporte->evidencias()->create([
            'ruta' => $foto->store('mantenimiento/evidencias', 'local'),
            'nombre' => mb_substr($foto->getClientOriginalName(), 0, 255),
            'pie' => $pie,
            'capturo_id' => $user->id,
        ]);
        activity('mantenimiento')->performedOn($reporte)->causedBy($user)->withProperties(['nombre' => $evidencia->nombre])->log('foto agregada');

        return $evidencia;
    }
}
