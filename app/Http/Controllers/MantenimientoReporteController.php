<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsultarMantenimientoRequest;
use App\Http\Requests\GuardarEvidenciaMantenimientoRequest;
use App\Http\Requests\GuardarReporteMantenimientoRequest;
use App\Http\Requests\SeguirReporteMantenimientoRequest;
use App\Models\Estacion;
use App\Models\MantenimientoEvidencia;
use App\Models\MantenimientoReporte;
use App\Services\Ecosistema\ActividadesEcosistema;
use App\Services\Mantenimiento\Catalogo;
use App\Services\Mantenimiento\ReporteService;
use App\Support\Roles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reportes de falla del equipamiento. */
class MantenimientoReporteController extends Controller
{
    public function __construct(private readonly ReporteService $service) {}

    public function index(ConsultarMantenimientoRequest $request): View
    {
        $this->authorize('viewAny', MantenimientoReporte::class);
        $usuario = $request->user();
        $esZona = $usuario->hasAnyRole(Roles::ZONA);
        abort_if(! $esZona && $usuario->estacion_id === null, 403);
        $filtros = $request->validated();

        return view('mantenimiento.reportes.index', [
            'filtros' => $filtros,
            'esZona' => $esZona,
            'estaciones' => $esZona ? Estacion::query()->orderBy('orden')->get(['id', 'nombre']) : collect(),
            'grupos' => Catalogo::grupos(),
            'reportes' => $this->service->listar($filtros, $esZona ? null : (int) $usuario->estacion_id),
            'puedeReportar' => $usuario->can('create', MantenimientoReporte::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', MantenimientoReporte::class);
        $equipo = (string) $request->query('equipo');

        return view('mantenimiento.reportes.create', [
            'estacion' => Estacion::query()->findOrFail($request->user()->estacionPropiaId()),
            'grupos' => Catalogo::grupos(),
            'equipo' => in_array($equipo, Catalogo::capturables(), true) ? $equipo : null,
        ]);
    }

    public function store(GuardarReporteMantenimientoRequest $request): RedirectResponse
    {
        $reporte = $this->service->crear($request->estacion(), $request->validated(), array_values($request->file('fotos', [])), $request->user());

        return redirect()->route('mantenimiento.reportes.show', $reporte)->with('status', __('Reporte registrado.'));
    }

    public function show(MantenimientoReporte $reporte, Request $request, ActividadesEcosistema $actividades): View
    {
        $this->authorize('view', $reporte);
        $usuario = $request->user();
        $puedeSeguir = $usuario->can('seguir', $reporte);

        return view('mantenimiento.reportes.show', [
            'reporte' => $reporte->load(['estacion', 'reportadoPor:id,name', 'avances.autor:id,name', 'evidencias', 'vinculosTickets']),
            'grupo' => Catalogo::equipo($reporte->equipo)['grupo'] ?? null,
            'puedeSeguir' => $puedeSeguir,
            'transiciones' => $puedeSeguir ? $this->service->transiciones($reporte, $usuario) : [],
            'puedeTickets' => $usuario->can('gestionar', MantenimientoReporte::class) && $actividades->disponible('mantenimiento_reporte'),
            'maxEvidencias' => (int) config('mantenimiento.max_evidencias'),
        ]);
    }

    public function seguir(SeguirReporteMantenimientoRequest $request, MantenimientoReporte $reporte): RedirectResponse
    {
        $this->service->seguir($reporte, $request->validated(), $request->user());

        return back()->with('status', __('Seguimiento guardado.'));
    }

    public function agregarFoto(GuardarEvidenciaMantenimientoRequest $request, MantenimientoReporte $reporte): RedirectResponse
    {
        $this->service->agregarFoto($reporte, $request->file('foto'), $request->validated('pie'), $request->user());

        return back()->with('status', __('Foto agregada.'));
    }

    public function quitarFoto(Request $request, MantenimientoReporte $reporte, MantenimientoEvidencia $evidencia): RedirectResponse
    {
        abort_unless($evidencia->reporte_id === $reporte->id, 404);
        $this->authorize('seguir', $reporte);
        $this->service->quitarFoto($evidencia, $request->user());

        return back()->with('status', __('Foto eliminada.'));
    }

    public function evidencia(MantenimientoReporte $reporte, MantenimientoEvidencia $evidencia): StreamedResponse
    {
        abort_unless($evidencia->reporte_id === $reporte->id, 404);
        $this->authorize('view', $reporte);
        abort_unless(Storage::disk('local')->exists($evidencia->ruta), 404);

        return Storage::disk('local')->response($evidencia->ruta, $evidencia->nombre, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function tickets(Request $request, MantenimientoReporte $reporte): RedirectResponse
    {
        $this->authorize('gestionar', MantenimientoReporte::class);
        $this->service->enviarATickets($reporte, $request->user());

        return back()->with('status', __('Reporte mandado a Tickets; el folio aparecerá en unos momentos.'));
    }
}
