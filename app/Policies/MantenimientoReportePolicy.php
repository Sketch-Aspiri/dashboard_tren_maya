<?php

namespace App\Policies;

use App\Models\MantenimientoReporte;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Auth\Access\Response;

/**
 * Reportes de falla. La estación dueña (o Edificio en la suya) reporta y da seguimiento; la Zona ve todos, da
 * seguimiento, confirma el cierre, reabre y los manda a Tickets. Un reporte ajeno no existe (404).
 */
class MantenimientoReportePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([...Roles::ZONA, Roles::ESTACION]);
    }

    public function view(User $user, MantenimientoReporte $reporte): Response
    {
        if ($user->hasAnyRole(Roles::ZONA) || ($user->hasRole(Roles::ESTACION) && $user->estacion_id === $reporte->estacion_id)) {
            return Response::allow();
        }

        return $user->hasRole(Roles::ESTACION) ? Response::denyAsNotFound() : Response::deny();
    }

    /** Siempre en la estación propia de la cuenta (Estación o Edificio). */
    public function create(User $user): bool
    {
        return $user->estacionPropiaId() !== null;
    }

    /** Notas, fotos y cambios de estado mientras no esté atendido (la Zona además puede reabrir). */
    public function seguir(User $user, MantenimientoReporte $reporte): Response
    {
        $ver = $this->view($user, $reporte);

        if ($ver->denied()) {
            return $ver;
        }

        return $reporte->estaAbierto() || $user->hasAnyRole(Roles::ZONA) ? Response::allow() : Response::deny();
    }

    /** Confirmar el cierre, reabrir y mandar a Tickets: solo la Zona. */
    public function gestionar(User $user): bool
    {
        return $user->hasAnyRole(Roles::ZONA);
    }
}
