<?php

namespace App\Http\Controllers;

use App\Http\Requests\SemanaVacacionRequest;
use App\Models\VacacionConsolidado;
use App\Models\VacacionPeriodo;
use App\Services\Vacaciones\VacacionConsolidadoSemanalService;
use App\Services\Vacaciones\VacacionSemanaService;
use App\Support\AlcanceEstacion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Semana de vacaciones: calendario y quién sale o entra. Cada estación ve solo su gente; la Zona ve
 * todo y descarga o regenera el consolidado que se genera solo cada lunes.
 */
class VacacionSemanaController extends Controller
{
    public function __construct(
        private readonly VacacionSemanaService $semanas,
        private readonly VacacionConsolidadoSemanalService $consolidados,
    ) {}

    public function index(SemanaVacacionRequest $request): View
    {
        $this->authorize('viewAny', VacacionPeriodo::class);

        $esZona = AlcanceEstacion::esTotal($request->user());
        $propia = $esZona ? null : AlcanceEstacion::estacionId($request->user());
        abort_if(! $esZona && $propia === null, 403);

        return view('vacaciones.semana', [
            'semana' => $this->semanas->semana($this->fecha($request->validated('semana')), $propia),
            'actual' => $this->fecha(null)->startOfWeek(CarbonImmutable::MONDAY),
            'esZona' => $esZona,
            'consolidados' => $esZona
                ? VacacionConsolidado::query()->with('generadoPor:id,name')->orderByDesc('semana_inicio')->limit(20)->get()
                : collect(),
        ]);
    }

    public function generar(SemanaVacacionRequest $request): RedirectResponse
    {
        $this->authorize('gestionar', VacacionPeriodo::class);

        $consolidado = $this->consolidados->generar($this->fecha($request->validated('semana')), $request->user());

        return redirect()->route('vacaciones.semana.index', ['semana' => $consolidado->semana_inicio->toDateString()])
            ->with('status', __('Consolidado de la semana del :fecha generado (salen :salen, entran :entran).', [
                'fecha' => $consolidado->semana_inicio->format('d/m/Y'),
                'salen' => $consolidado->salen,
                'entran' => $consolidado->entran,
            ]));
    }

    public function descargar(VacacionConsolidado $consolidado, Request $request): StreamedResponse
    {
        $this->authorize('gestionar', VacacionPeriodo::class);

        abort_unless(Storage::disk('local')->exists($consolidado->ruta), 404);

        activity('vacaciones')->performedOn($consolidado)->causedBy($request->user())->log('consolidado semanal de vacaciones descargado');

        return Storage::disk('local')->download($consolidado->ruta, $consolidado->nombre, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function fecha(?string $semana): CarbonImmutable
    {
        return CarbonImmutable::parse($semana ?? CarbonImmutable::now('America/Cancun')->toDateString());
    }
}
