<?php

namespace App\Services\Mantenimiento;

use App\Models\Estacion;
use App\Models\MantenimientoEstado;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Captura de cantidad y estatus del equipamiento de una estación. */
final class EstadoService
{
    /** @return Collection<string, MantenimientoEstado> por clave de equipo */
    public function deEstacion(Estacion $estacion): Collection
    {
        return MantenimientoEstado::query()->where('estacion_id', $estacion->id)->get()->keyBy('equipo');
    }

    /**
     * Guarda lo capturado de varios equipos. Solo cambia (y vuelve a fechar) los renglones con datos distintos;
     * la bitácora recibe un solo registro por guardado.
     *
     * @param  array<string, array{estatus: string, cantidad?: int|string|null}>  $filas  clave => datos validados
     * @return int equipos que cambiaron
     */
    public function guardar(Estacion $estacion, array $filas, User $user): int
    {
        return DB::transaction(function () use ($estacion, $filas, $user) {
            $actuales = MantenimientoEstado::query()->where('estacion_id', $estacion->id)->lockForUpdate()->get()->keyBy('equipo');
            $cambios = [];

            foreach (array_intersect_key($filas, array_flip(Catalogo::capturables())) as $equipo => $fila) {
                $cantidad = ($fila['cantidad'] ?? null) === null || $fila['cantidad'] === '' ? null : (int) $fila['cantidad'];
                $estado = $actuales->get($equipo)
                    ?? new MantenimientoEstado(['estacion_id' => $estacion->id, 'equipo' => $equipo, 'estatus' => MantenimientoEstado::SIN_DATO]);
                // Un renglón nuevo sin ningún dato no se crea.
                $vacio = ! $estado->exists && $fila['estatus'] === MantenimientoEstado::SIN_DATO && $cantidad === null;
                $estado->fill(['estatus' => $fila['estatus'], 'cantidad' => $cantidad]);

                if ($vacio || ($estado->exists && ! $estado->isDirty(['estatus', 'cantidad']))) {
                    continue;
                }

                $estado->fill(['actualizado_por' => $user->id])->save();
                $cambios[$equipo] = ['estatus' => $estado->estatus, 'cantidad' => $cantidad];
            }

            if ($cambios !== []) {
                activity('mantenimiento')->performedOn($estacion)->causedBy($user)->withProperties(['equipos' => $cambios])->log('estatus de equipamiento actualizado');
            }

            return count($cambios);
        });
    }

    /** El reporte de una falla actualiza el estatus del equipo, conservando la cantidad. */
    public function fijarEstatus(Estacion $estacion, string $equipo, string $estatus, User $user): void
    {
        $cantidad = MantenimientoEstado::query()->where(['estacion_id' => $estacion->id, 'equipo' => $equipo])->value('cantidad');
        $this->guardar($estacion, [$equipo => ['estatus' => $estatus, 'cantidad' => $cantidad]], $user);
    }
}
