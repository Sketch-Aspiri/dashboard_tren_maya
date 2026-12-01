<?php

namespace App\Support;

use App\Models\Estacion;
use App\Models\User;

/**
 * ¿El usuario ve todo (roles de zona) o queda restringido a una estación?
 * Qué secciones y hojas abre una estación lo decide VisibilidadSecciones
 * (permisos por sección/hoja); esto solo identifica al usuario. Cualquier
 * caso sin rol de zona ni estación no ve nada (falla cerrada).
 */
final class AlcanceEstacion
{
    public static function esTotal(User $usuario): bool
    {
        return $usuario->hasAnyRole(Roles::ZONA);
    }

    /**
     * Id de la estación a la que queda restringido el usuario; null si no
     * está restringido (zona) o no tiene estación (no ve nada).
     */
    public static function estacionId(User $usuario): ?int
    {
        if (self::esTotal($usuario)) {
            return null;
        }

        return $usuario->hasRole(Roles::ESTACION) ? $usuario->estacion_id : null;
    }

    /**
     * Estación cuya selección de vacaciones carga y envía esta cuenta: la del jefe de estación o, para
     * Edificio, "Edificio Zonal Este" (no tiene jefe con cuenta Estación). null si no le toca ninguna.
     */
    public static function estacionACargo(User $usuario): ?int
    {
        if ($usuario->hasRole(Roles::ESTACION)) {
            return in_array(Areas::JEFE, $usuario->areas(), true) ? $usuario->estacion_id : null;
        }

        return $usuario->hasRole(Roles::EDIFICIO) ? Estacion::edificioId() : null;
    }
}
