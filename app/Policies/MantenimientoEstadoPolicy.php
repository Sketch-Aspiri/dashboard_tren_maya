<?php

namespace App\Policies;

use App\Models\Estacion;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Auth\Access\Response;

/**
 * Equipamiento por estación. Cada estación ve y captura lo suyo (Edificio, "Edificio Zonal Este"); la Zona ve
 * todas. Con áreas estrictas solo entran el equipo Mantenimiento y el jefe de estación (Gate::before).
 */
class MantenimientoEstadoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([...Roles::ZONA, Roles::ESTACION]);
    }

    public function ver(User $user, Estacion $estacion): Response
    {
        if ($user->hasAnyRole(Roles::ZONA) || ($user->hasRole(Roles::ESTACION) && $user->estacion_id === $estacion->id)) {
            return Response::allow();
        }

        return $user->hasRole(Roles::ESTACION) ? Response::denyAsNotFound() : Response::deny();
    }

    public function capturar(User $user, Estacion $estacion): Response
    {
        if ($user->estacionPropiaId() === $estacion->id) {
            return Response::allow();
        }

        return $user->hasRole(Roles::ESTACION) ? Response::denyAsNotFound() : Response::deny();
    }
}
