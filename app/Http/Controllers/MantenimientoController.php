<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsultarMantenimientoRequest;
use App\Http\Requests\GuardarEstadosMantenimientoRequest;
use App\Models\Estacion;
use App\Models\MantenimientoEstado;
use App\Models\MantenimientoReporte;
use App\Services\Mantenimiento\Catalogo;
use App\Services\Mantenimiento\EstadoService;
use App\Services\Mantenimiento\MatrizService;
use App\Services\Mantenimiento\ReporteService;
use App\Support\Roles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Equipamiento: matriz de la Zona, hoja de cada estación y un módulo por equipo dentro de su grupo. */
class MantenimientoController extends Controller
{
    public function __construct(
        private readonly EstadoService $estados,
        private readonly MatrizService $matriz,
        private readonly ReporteService $reportes,
    ) {}

    public function index(ConsultarMantenimientoRequest $request): View|RedirectResponse
    {
        $this->authorize('viewAny', MantenimientoEstado::class);
        $usuario = $request->user();

        if ($usuario->hasRole(Roles::ESTACION)) {
            abort_if($usuario->estacion_id === null, 403);

            return redirect()->route('mantenimiento.estacion', $usuario->estacion_id);
        }

        $filtros = $request->safe()->only(['grupo', 'coordinacion']);
        $equipos = collect(Catalogo::equipos())
            ->when($filtros['grupo'] ?? null, fn ($c, $grupo) => $c->where('grupo', $grupo))
            ->when($filtros['coordinacion'] ?? null, fn ($c, $coord) => $c->filter(fn (array $e) => in_array($coord, $e['coordinaciones'], true)));
        $estaciones = $this->matriz->estaciones();
        $abiertos = $this->reportes->listar([]);

        return view('mantenimiento.index', [
            'filtros' => $filtros,
            'grupos' => Catalogo::grupos(),
            'equipos' => $equipos->groupBy('grupo', true),
            'estaciones' => $estaciones,
            'celdas' => $this->matriz->celdas($estaciones->modelKeys(), $equipos->keys()->all()),
            'abiertos' => $abiertos->count(),
            'extraUrgentes' => $abiertos->where('prioridad', MantenimientoReporte::EXTRA_URGENTE)->count(),
            'porConfirmar' => $abiertos->where('estado', MantenimientoReporte::POR_CONFIRMAR)->count(),
        ]);
    }

    /** La hoja de una estación: todo su equipamiento con sus reportes abiertos. */
    public function estacion(Estacion $estacion, Request $request): View
    {
        $this->authorize('ver', [MantenimientoEstado::class, $estacion]);

        return view('mantenimiento.estacion', [
            'estacion' => $estacion,
            'grupos' => Catalogo::grupos(),
            'celdas' => $this->matriz->celdas([$estacion->id], array_keys(Catalogo::equipos())),
            'estados' => $this->estados->deEstacion($estacion),
            'reportes' => $this->reportes->listar([], $estacion->id)->groupBy('equipo'),
            'puedeCapturar' => $request->user()->can('capturar', [MantenimientoEstado::class, $estacion]),
        ]);
    }

    /** Resumen de un grupo: captura de la estación propia y, para la Zona, el grupo en todas las estaciones. */
    public function grupo(string $grupo, Request $request): View
    {
        $this->authorize('viewAny', MantenimientoEstado::class);
        abort_unless(isset(Catalogo::grupos()[$grupo]), 404);

        $usuario = $request->user();
        $propia = $usuario->estacionPropiaId();
        $estacion = $propia === null ? null : Estacion::query()->find($propia);
        $esZona = $usuario->hasAnyRole(Roles::ZONA);
        $estaciones = $esZona ? $this->matriz->estaciones() : collect();
        $claves = array_keys(Catalogo::grupos()[$grupo]['equipos']);

        return view('mantenimiento.grupo', [
            'grupo' => $grupo,
            'definicion' => Catalogo::grupos()[$grupo],
            'estacion' => $estacion,
            'estados' => $estacion === null ? collect() : $this->estados->deEstacion($estacion),
            'esZona' => $esZona,
            'estaciones' => $estaciones,
            'celdas' => $esZona ? $this->matriz->celdas($estaciones->modelKeys(), $claves) : [],
        ]);
    }

    /** El módulo de un equipo: su estatus por estación y sus reportes abiertos. */
    public function equipo(string $grupo, string $equipo, Request $request): View|RedirectResponse
    {
        $this->authorize('viewAny', MantenimientoEstado::class);
        $definicion = Catalogo::equipo($equipo);
        abort_unless($definicion !== null && $definicion['grupo'] === $grupo, 404);

        if ($definicion['modulo'] === 'ptar') {
            return redirect()->route('ptar.index');
        }

        $usuario = $request->user();
        $esZona = $usuario->hasAnyRole(Roles::ZONA);
        abort_if(! $esZona && $usuario->estacion_id === null, 403);
        $estaciones = $esZona ? $this->matriz->estaciones() : Estacion::query()->whereKey($usuario->estacion_id)->get();

        return view('mantenimiento.equipo', [
            'grupo' => $grupo,
            'definicionGrupo' => Catalogo::grupos()[$grupo],
            'equipo' => $definicion,
            'estaciones' => $estaciones,
            'estados' => MantenimientoEstado::query()->where('equipo', $equipo)->whereIn('estacion_id', $estaciones->modelKeys())->get()->keyBy('estacion_id'),
            'reportes' => $this->reportes->listar(['equipo' => $equipo], $esZona ? null : (int) $usuario->estacion_id),
            'puedeReportar' => $usuario->can('create', MantenimientoReporte::class),
        ]);
    }

    public function guardar(GuardarEstadosMantenimientoRequest $request, Estacion $estacion, string $grupo): RedirectResponse
    {
        $cambios = $this->estados->guardar($estacion, $request->validated('equipos'), $request->user());

        return back()->with('status', $cambios === 0
            ? __('No había cambios que guardar.')
            : trans_choice('Se actualizó :n equipo.|Se actualizaron :n equipos.', $cambios, ['n' => $cambios]));
    }
}
