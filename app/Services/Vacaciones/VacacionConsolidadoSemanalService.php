<?php

namespace App\Services\Vacaciones;

use App\Models\User;
use App\Models\VacacionConsolidado;
use App\Services\Ecosistema\AvisosEcosistema;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Genera y guarda el consolidado de vacaciones de una semana (lunes a domingo). Regenerarlo
 * para la misma semana reemplaza el archivo: siempre queda uno por semana.
 */
final class VacacionConsolidadoSemanalService
{
    public function __construct(
        private readonly VacacionSemanaService $semanas,
        private readonly VacacionSemanaLibro $libro,
        private readonly AvisosEcosistema $avisos,
    ) {}

    public function generar(CarbonImmutable $fecha, ?User $usuario = null, bool $avisar = false): VacacionConsolidado
    {
        $semana = $this->semanas->semana($fecha);
        $lunes = $semana['lunes'];

        $ruta = 'vacaciones/consolidados/vacaciones_semana_'.$lunes->toDateString().'.xlsx';
        Storage::disk('local')->makeDirectory('vacaciones/consolidados');
        $libro = $this->libro->generar($semana);
        (new Xlsx($libro))->save(Storage::disk('local')->path($ruta));
        $libro->disconnectWorksheets();

        $cifras = ['salen' => $semana['salen']->count(), 'entran' => $semana['entran']->count(), 'personas' => $semana['personas']->count()];

        $registro = VacacionConsolidado::query()->updateOrCreate(
            ['semana_inicio' => $lunes->toDateString()],
            [
                'ruta' => $ruta,
                'nombre' => 'VACACIONES_ZO_Semana_'.$lunes->format('d-m-Y').'.xlsx',
                ...$cifras,
                'generado_por' => $usuario?->id,
            ],
        );

        activity('vacaciones')->performedOn($registro)->causedBy($usuario)
            ->withProperties(['semana' => $lunes->toDateString(), ...$cifras])
            ->log('consolidado semanal de vacaciones generado');

        if ($avisar) {
            $this->avisos->vacacionConsolidadoListo($registro);
        }

        return $registro;
    }
}
