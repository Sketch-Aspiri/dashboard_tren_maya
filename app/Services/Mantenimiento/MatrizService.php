<?php

namespace App\Services\Mantenimiento;

use App\Models\Estacion;
use App\Models\MantenimientoEstado;
use App\Models\MantenimientoReporte;
use App\Models\PtarHallazgo;
use App\Models\PtarPlanta;
use App\Models\PtarRegistro;
use App\Services\Ptar\PtarService;
use Illuminate\Database\Eloquent\Collection;

/** Matriz equipo × estación (la "portada" del cuadro): estatus y reportes abiertos de cada celda. */
final class MatrizService
{
    public function __construct(private readonly PtarService $ptar) {}

    /** @return Collection<int, Estacion> */
    public function estaciones(): Collection
    {
        return Estacion::query()->orderBy('orden')->get(['id', 'nombre', 'codigo', 'orden']);
    }

    /**
     * @param  list<int>  $ids  estaciones
     * @param  list<string>  $equipos
     * @return array<string, array<int, array{estatus: string, abiertos: int}>> equipo => estación => celda
     */
    public function celdas(array $ids, array $equipos): array
    {
        $estados = MantenimientoEstado::query()->whereIn('estacion_id', $ids)->whereIn('equipo', $equipos)->get()
            ->keyBy(fn (MantenimientoEstado $e) => $e->equipo.'|'.$e->estacion_id);
        $abiertos = MantenimientoReporte::query()->whereIn('estacion_id', $ids)->whereIn('equipo', $equipos)
            ->where('estado', '!=', MantenimientoReporte::ATENDIDO)
            ->selectRaw('equipo, estacion_id, count(*) as total')->groupBy('equipo', 'estacion_id')->toBase()->get()
            ->keyBy(fn (object $r) => $r->equipo.'|'.$r->estacion_id);
        $celdas = [];

        foreach ($equipos as $equipo) {
            if ((Catalogo::equipo($equipo)['modulo'] ?? null) === 'ptar') {
                $celdas[$equipo] = $this->ptar($ids);

                continue;
            }

            foreach ($ids as $id) {
                $celdas[$equipo][$id] = [
                    'estatus' => $estados->get($equipo.'|'.$id)?->estatus ?? MantenimientoEstado::SIN_DATO,
                    'abiertos' => (int) ($abiertos->get($equipo.'|'.$id)?->total ?? 0),
                ];
            }
        }

        return $celdas;
    }

    /**
     * La planta de tratamiento se lee del módulo PTAR: semáforo del mes en curso y hallazgos sin cerrar.
     *
     * @param  list<int>  $ids
     * @return array<int, array{estatus: string, abiertos: int}>
     */
    private function ptar(array $ids): array
    {
        $mes = $this->ptar->mesActual();
        $plantas = PtarPlanta::query()->where('activa', true)->whereIn('estacion_id', $ids)->get()->keyBy('estacion_id');
        $registros = PtarRegistro::query()->with('equipos')->where($mes)->whereIn('estacion_id', $ids)->get()->keyBy('estacion_id');
        $abiertos = PtarHallazgo::query()->where('estado', '!=', PtarHallazgo::CERRADO)
            ->selectRaw('planta_id, count(*) as total')->groupBy('planta_id')->pluck('total', 'planta_id');
        $estatus = [
            PtarService::VERDE => MantenimientoEstado::OPERATIVO,
            PtarService::AMBAR => MantenimientoEstado::CON_FALLAS,
            PtarService::ROJO => MantenimientoEstado::FUERA_SERVICIO,
            PtarService::GRIS => MantenimientoEstado::SIN_DATO,
        ];
        $celdas = [];

        foreach ($ids as $id) {
            $planta = $plantas->get($id);
            $celdas[$id] = [
                'estatus' => $planta === null ? MantenimientoEstado::NO_APLICA : $estatus[$this->ptar->semaforo($registros->get($id))],
                'abiertos' => $planta === null ? 0 : (int) ($abiertos[$planta->id] ?? 0),
            ];
        }

        return $celdas;
    }
}
