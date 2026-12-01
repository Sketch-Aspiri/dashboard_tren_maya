<?php

namespace App\Policies;

use App\Enums\EmpleadoEstatus;
use App\Models\Empleado;
use App\Models\User;
use App\Support\AlcanceEstacion;
use App\Support\Roles;
use Illuminate\Auth\Access\Response;

/**
 * Selección de vacaciones del personal. La persona solo toca la suya. El jefe de estación (Edificio, para
 * su propio personal) carga a quien no pudo entrar y envía la estación. Edificio da el visto bueno y la
 * Zona configura el catálogo.
 */
class VacacionPlanPolicy
{
    /** Elegir, enviar y retirar la propia selección: cualquier cuenta ligada a una ficha de empleado, sea cual sea su rol. */
    public function propio(User $user): bool
    {
        return $user->empleado_id !== null;
    }

    /** Ver la bandeja de revisión (la estación solo ve su estación). */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([...Roles::ZONA, Roles::ESTACION]);
    }

    /** Ajustar días y administrar el catálogo y los topes. */
    public function gestionar(User $user): bool
    {
        return $user->hasAnyRole(Roles::ZONA);
    }

    /** Cargar o marcar sin vacaciones a una persona activa de la estación a su cargo; la de otra no existe (404). */
    public function cargar(User $user, Empleado $empleado): Response
    {
        $estacionId = AlcanceEstacion::estacionACargo($user);

        if ($estacionId === null) {
            return Response::deny();
        }

        return $empleado->estacion_id === $estacionId && $empleado->estatus === EmpleadoEstatus::Activo
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Enviar la estación a su cargo, completa, a Edificio. */
    public function enviarEstacion(User $user): bool
    {
        return AlcanceEstacion::estacionACargo($user) !== null;
    }

    /** Visto bueno o devolución de una estación ya enviada, y el Excel para Coordinación. */
    public function vistoBueno(User $user): bool
    {
        return $user->hasAnyRole([Roles::EDIFICIO, Roles::ADMINISTRADOR]);
    }
}
