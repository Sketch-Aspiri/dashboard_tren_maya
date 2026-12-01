<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarSeleccionVacacionRequest;
use App\Models\VacacionPlan;
use App\Services\Vacaciones\SeleccionVacacionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Vista de la persona (rol Personal): elige un periodo por trimestre, ve el cupo de su estación y envía.
 */
class MiVacacionController extends Controller
{
    public function __construct(private readonly SeleccionVacacionService $service) {}

    public function show(Request $request): View
    {
        $this->authorize('propio', VacacionPlan::class);

        $datos = $this->service->datosSeleccion($this->service->planDe($request->user()->empleado, (int) config('vacaciones.anio_seleccion')));

        return view('vacaciones.seleccion.mi', $datos);
    }

    public function guardar(GuardarSeleccionVacacionRequest $request): RedirectResponse
    {
        $this->service->guardar($this->miPlan($request), $request->validated('periodos'));

        return back()->with('status', __('Se guardó tu selección. Falta enviarla para que la revise tu jefe.'));
    }

    public function enviar(Request $request): RedirectResponse
    {
        $this->authorize('propio', VacacionPlan::class);
        $this->service->enviar($this->miPlan($request));

        return back()->with('status', __('Enviaste tu selección. Tu jefe de estación la revisará.'));
    }

    public function retirar(Request $request): RedirectResponse
    {
        $this->authorize('propio', VacacionPlan::class);
        $this->service->retirar($this->miPlan($request));

        return back()->with('status', __('Retiraste tu envío; ya puedes cambiar tu selección.'));
    }

    private function miPlan(Request $request): VacacionPlan
    {
        return $this->service->planDe($request->user()->empleado, (int) config('vacaciones.anio_seleccion'));
    }
}
