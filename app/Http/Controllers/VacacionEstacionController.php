<?php

namespace App\Http\Controllers;

use App\Http\Requests\CargarSeleccionVacacionRequest;
use App\Http\Requests\ResolverEstacionVacacionRequest;
use App\Models\Empleado;
use App\Models\Estacion;
use App\Models\VacacionPlan;
use App\Services\Vacaciones\SeleccionVacacionService;
use App\Services\Vacaciones\VacacionEstacionService;
use App\Services\Vacaciones\VacacionSeleccionLibro;
use App\Support\AlcanceEstacion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * El jefe carga a quien no pudo entrar y envía su estación; Edificio da el visto bueno o la devuelve y
 * descarga el Excel para Coordinación Central.
 */
class VacacionEstacionController extends Controller
{
    public function __construct(private readonly VacacionEstacionService $service) {}

    public function cargar(Empleado $empleado, SeleccionVacacionService $seleccion): View
    {
        $this->authorize('cargar', [VacacionPlan::class, $empleado]);

        return view('vacaciones.seleccion.cargar', [
            'empleado' => $empleado,
            ...$seleccion->datosSeleccion($seleccion->planDe($empleado, (int) config('vacaciones.anio_seleccion'))),
        ]);
    }

    public function guardar(CargarSeleccionVacacionRequest $request, Empleado $empleado): RedirectResponse
    {
        $this->service->cargar($request->user(), $empleado, $request->validated('periodos'));

        return redirect()->route('vacaciones.seleccion.revision')->with('status', __('Se cargó la selección de :nombre.', ['nombre' => $empleado->nombre_completo]));
    }

    public function sinVacaciones(Request $request, Empleado $empleado): RedirectResponse
    {
        $this->authorize('cargar', [VacacionPlan::class, $empleado]);
        $this->service->marcarSinVacaciones($request->user(), $empleado, true);

        return back()->with('status', __(':nombre queda sin vacaciones este año.', ['nombre' => $empleado->nombre_completo]));
    }

    public function conVacaciones(Request $request, Empleado $empleado): RedirectResponse
    {
        $this->authorize('cargar', [VacacionPlan::class, $empleado]);
        $this->service->marcarSinVacaciones($request->user(), $empleado, false);

        return back()->with('status', __('Se quitó la marca de sin vacaciones.'));
    }

    public function enviar(Request $request): RedirectResponse
    {
        $this->authorize('enviarEstacion', VacacionPlan::class);
        $this->service->enviar($request->user(), (int) AlcanceEstacion::estacionACargo($request->user()));

        return back()->with('status', __('Enviaste la estación a Edificio.'));
    }

    public function vistoBueno(ResolverEstacionVacacionRequest $request, Estacion $estacion): RedirectResponse
    {
        $this->service->vistoBueno($estacion, $request->user(), $request->validated('comentario'));

        return back()->with('status', __('Visto bueno de :estacion. Ya puedes descargar el Excel.', ['estacion' => $estacion->nombre]));
    }

    public function devolver(ResolverEstacionVacacionRequest $request, Estacion $estacion): RedirectResponse
    {
        $this->service->devolver($estacion, $request->user(), (string) $request->validated('comentario'));

        return back()->with('status', __('Se devolvió :estacion al jefe de estación.', ['estacion' => $estacion->nombre]));
    }

    public function excel(Request $request, VacacionSeleccionLibro $libro): BinaryFileResponse
    {
        $this->authorize('vistoBueno', VacacionPlan::class);

        $anio = (int) config('vacaciones.anio_seleccion');
        $ruta = tempnam(sys_get_temp_dir(), 'vac');
        $libro->generar($anio, $ruta);
        activity('vacaciones')->causedBy($request->user())->withProperties(['anio' => $anio])->log('excel de selección de vacaciones descargado');

        return response()->download($ruta, sprintf('Seleccion de vacaciones %d.xlsx', $anio), [
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend();
    }
}
