<?php

namespace App\Services\Vacaciones;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Libro semanal para Coordinación: CONSOLIDADO (quién sale y quién entra), CALENDARIO de la semana
 * y el calendario de cada estación. Todo el texto va como cadena (nunca como fórmula).
 */
final class VacacionSemanaLibro
{
    private const MARCAS = ['sale' => 'SALE', 'vacaciones' => 'VACACIONES', 'entra' => 'ENTRA'];

    private const COLORES = ['sale' => 'FDE9C8', 'vacaciones' => 'E6F2EE', 'entra' => 'D9E8FB'];

    private const MOVIMIENTO = ['Estación', 'No. Empleado', 'Nombre', 'Puesto', 'Sale', 'Se presenta', 'Días hábiles'];

    /**
     * @param  array<string, mixed>  $semana  resultado de VacacionSemanaService::semana()
     */
    public function generar(array $semana): Spreadsheet
    {
        $libro = new Spreadsheet;
        $consolidado = $libro->getActiveSheet()->setTitle('CONSOLIDADO');
        $rango = $semana['lunes']->format('d/m/Y').' al '.$semana['domingo']->format('d/m/Y');

        $this->fila($consolidado, 1, ['Vacaciones de la semana del '.$rango]);
        $consolidado->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $siguiente = $this->bloque($consolidado, 3, 'SALEN DE VACACIONES', $semana['salen']);
        $this->bloque($consolidado, $siguiente + 1, 'ENTRAN (SE PRESENTAN)', $semana['entran']);
        $this->anchos($consolidado, [24, 14, 34, 32, 18, 18, 13]);

        $this->calendario($libro->createSheet()->setTitle('CALENDARIO'), $semana['dias'], $semana['personas']);

        $usados = ['consolidado' => true, 'calendario' => true];

        foreach ($semana['personas']->groupBy('estacion') as $estacion => $personas) {
            $this->calendario($libro->createSheet()->setTitle($this->titulo((string) $estacion, $usados)), $semana['dias'], $personas);
        }

        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $periodos
     * @return int primera fila libre
     */
    private function bloque(Worksheet $hoja, int $fila, string $titulo, Collection $periodos): int
    {
        $this->fila($hoja, $fila, [$titulo.' ('.$periodos->count().')']);
        $hoja->getStyle('A'.$fila)->getFont()->setBold(true);
        $this->fila($hoja, ++$fila, self::MOVIMIENTO);
        $this->encabezado($hoja, 'A'.$fila.':G'.$fila);

        if ($periodos->isEmpty()) {
            $this->fila($hoja, ++$fila, ['Nadie esta semana']);

            return $fila + 1;
        }

        foreach ($periodos as $p) {
            $this->fila($hoja, ++$fila, [
                $p['estacion'], $p['no_empleado'], $p['nombre'], $p['puesto'],
                $this->fecha($p['sale']), $this->fecha($p['entra']), (string) $p['dias'],
            ]);
        }

        return $fila + 1;
    }

    /**
     * @param  list<array{fecha: CarbonImmutable, inhabil: string|null}>  $dias
     * @param  Collection<int, array<string, mixed>>  $personas
     */
    private function calendario(Worksheet $hoja, array $dias, Collection $personas): void
    {
        $columnas = ['Estación', 'No. Empleado', 'Nombre'];

        foreach ($dias as $dia) {
            $columnas[] = $this->fecha($dia['fecha']).($dia['inhabil'] !== null ? ' (inhábil)' : '');
        }

        $this->fila($hoja, 1, $columnas);
        $this->encabezado($hoja, 'A1:J1');
        $fila = 2;

        foreach ($personas as $p) {
            $this->fila($hoja, $fila, [
                $p['estacion'], $p['no_empleado'], $p['nombre'],
                ...array_map(fn (?string $m) => self::MARCAS[$m] ?? '', $p['marcas']),
            ]);

            foreach ($p['marcas'] as $i => $marca) {
                if ($marca !== null) {
                    $hoja->getStyle([$i + 4, $fila, $i + 4, $fila])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLORES[$marca]);
                }
            }

            $fila++;
        }

        if ($personas->isEmpty()) {
            $this->fila($hoja, 2, ['Nadie de vacaciones esta semana']);
        }

        $this->anchos($hoja, [24, 14, 34, 15, 15, 15, 15, 15, 15, 15]);
        $hoja->freezePane('D2');
    }

    private function fecha(CarbonImmutable $fecha): string
    {
        return ucfirst($fecha->locale('es')->translatedFormat('D')).' '.$fecha->format('d/m/Y');
    }

    private function encabezado(Worksheet $hoja, string $rango): void
    {
        $hoja->getStyle($rango)->getFont()->setBold(true);
        $hoja->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2EE');
        $hoja->getStyle($rango)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    /**
     * @param  list<string>  $valores
     */
    private function fila(Worksheet $hoja, int $fila, array $valores): void
    {
        foreach ($valores as $indice => $valor) {
            $hoja->setCellValueExplicit([$indice + 1, $fila], (string) $valor, DataType::TYPE_STRING);
        }
    }

    /**
     * @param  list<int>  $anchos
     */
    private function anchos(Worksheet $hoja, array $anchos): void
    {
        foreach ($anchos as $indice => $ancho) {
            $hoja->getColumnDimensionByColumn($indice + 1)->setWidth($ancho);
        }
    }

    /**
     * Título válido de hoja de Excel (máx. 31, sin : \ / ? * [ ]) y único.
     *
     * @param  array<string, true>  $usados
     */
    private function titulo(string $nombre, array &$usados): string
    {
        $base = mb_substr(trim((string) preg_replace('/[\[\]\*\?:\\\\\/]+/u', ' ', $nombre)), 0, 28) ?: 'Hoja';
        $titulo = $base;

        for ($n = 2; isset($usados[mb_strtolower($titulo)]); $n++) {
            $titulo = $base.' '.$n;
        }

        $usados[mb_strtolower($titulo)] = true;

        return $titulo;
    }
}
