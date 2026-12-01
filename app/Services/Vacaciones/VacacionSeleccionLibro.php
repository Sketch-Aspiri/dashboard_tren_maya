<?php

namespace App\Services\Vacaciones;

use App\Enums\EmpleadoEstatus;
use App\Models\VacacionEstacionEnvio;
use App\Models\VacacionPlan;
use App\Models\VacacionSeleccion;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Excel de las estaciones con visto bueno, para mandarlo a Coordinación Central.
 * No publica el rol: solo lee las selecciones ya autorizadas.
 */
final class VacacionSeleccionLibro
{
    private const ENCABEZADO = ['No. Empleado', 'Nombre completo', 'Puesto', 'Estación', 'Días correspondientes',
        '1T Inicio', '1T Término', '1T Días', '2T Inicio', '2T Término', '2T Días',
        '3T Inicio', '3T Término', '3T Días', '4T Inicio', '4T Término', '4T Días', 'Total', 'Origen'];

    public function generar(int $anio, string $ruta): void
    {
        $estaciones = VacacionEstacionEnvio::query()->with('estacion:id,nombre,orden')
            ->where(['anio' => $anio, 'estado' => VacacionEstacionEnvio::VISTO_BUENO])->get()
            ->sortBy(fn (VacacionEstacionEnvio $e) => sprintf('%03d%s', $e->estacion?->orden ?? 999, $e->estacion?->nombre));

        $planes = VacacionPlan::query()->with(['empleado:id,no_empleado,nombre_completo,puesto', 'estacion:id,nombre,orden', 'selecciones.periodo'])
            ->where('anio', $anio)->whereIn('estacion_id', $estaciones->pluck('estacion_id'))
            ->whereHas('empleado', fn ($q) => $q->where('estatus', EmpleadoEstatus::Activo))
            ->where(fn ($q) => $q->where('estado', VacacionPlan::AUTORIZADA)->orWhere('sin_vacaciones', true))
            ->get()->sortBy(fn (VacacionPlan $p) => sprintf('%03d%s%s', $p->estacion?->orden ?? 999, $p->estacion?->nombre, $p->empleado?->nombre_completo));

        $libro = new Spreadsheet;
        $general = $libro->getActiveSheet()->setTitle('GENERAL');
        $this->hoja($general, $planes);
        $usados = ['general' => true];

        foreach ($planes->groupBy(fn (VacacionPlan $p) => $p->estacion?->nombre ?? 'Sin estación') as $nombre => $grupo) {
            $this->hoja($libro->createSheet()->setTitle($this->titulo((string) $nombre, $usados)), $grupo);
        }

        $libro->setActiveSheetIndex(0);
        (new Xlsx($libro))->save($ruta);
        $libro->disconnectWorksheets();
    }

    /** @param  iterable<VacacionPlan>  $planes */
    private function hoja(Worksheet $hoja, iterable $planes): void
    {
        $hoja->fromArray(self::ENCABEZADO, null, 'A1');
        $fila = 2;

        foreach ($planes as $plan) {
            $porTrimestre = $plan->selecciones->keyBy('trimestre');
            $linea = [$plan->empleado?->no_empleado, $plan->empleado?->nombre_completo, $plan->empleado?->puesto, $plan->estacion?->nombre, $plan->dias_correspondientes];

            foreach ([1, 2, 3, 4] as $t) {
                $s = $porTrimestre->get($t);
                array_push($linea, $s?->periodo->inicio->format('d/m/Y'), $s?->periodo->fin->format('d/m/Y'), $s instanceof VacacionSeleccion ? $s->periodo->dias : null);
            }

            $linea[] = $plan->sin_vacaciones ? 0 : $plan->diasElegidos();
            $linea[] = $plan->sin_vacaciones ? 'Sin vacaciones' : ($plan->cargada_por === null ? 'Personal' : 'Jefe de estación');
            $this->escribir($hoja, $linea, $fila++);
        }

        $this->formato($hoja, count(self::ENCABEZADO));
    }

    /** @param  list<mixed>  $linea */
    private function escribir(Worksheet $hoja, array $linea, int $fila): void
    {
        foreach (array_values($linea) as $i => $valor) {
            $celda = $hoja->getCell([$i + 1, $fila]);
            is_int($valor) ? $celda->setValue($valor) : $celda->setValueExplicit((string) ($valor ?? ''));
        }
    }

    private function formato(Worksheet $hoja, int $columnas): void
    {
        $ultima = Coordinate::stringFromColumnIndex($columnas);
        $hoja->getStyle('A1:'.$ultima.'1')->getFont()->setBold(true);
        $hoja->getStyle('A1:'.$ultima.'1')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $hoja->freezePane('A2');

        for ($c = 1; $c <= $columnas; $c++) {
            $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
    }

    /** @param  array<string, true>  $usados */
    private function titulo(string $nombre, array &$usados): string
    {
        $base = mb_substr((string) preg_replace('/[\[\]\*\?:\\\\\/]+/u', ' ', $nombre), 0, 28) ?: 'Hoja';
        $titulo = $base;

        for ($n = 2; isset($usados[mb_strtolower($titulo)]); $n++) {
            $titulo = $base.' '.$n;
        }

        $usados[mb_strtolower($titulo)] = true;

        return $titulo;
    }
}
