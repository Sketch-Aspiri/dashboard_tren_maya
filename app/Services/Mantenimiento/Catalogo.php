<?php

namespace App\Services\Mantenimiento;

/** Lectura del catálogo de equipamiento (config/mantenimiento.php). */
final class Catalogo
{
    /** @return array<string, array{nombre: string, equipos: array<string, array<string, mixed>>}> */
    public static function grupos(): array
    {
        return (array) config('mantenimiento.grupos');
    }

    /**
     * Todos los equipos en el orden de los grupos.
     *
     * @return array<string, array{clave: string, nombre: string, grupo: string, coordinaciones: list<string>, modulo: string|null}>
     */
    public static function equipos(): array
    {
        $equipos = [];

        foreach (self::grupos() as $grupo => $definicion) {
            foreach ($definicion['equipos'] as $clave => $equipo) {
                $equipos[$clave] = ['clave' => $clave, 'grupo' => $grupo, 'modulo' => $equipo['modulo'] ?? null] + $equipo;
            }
        }

        return $equipos;
    }

    /** @return array{clave: string, nombre: string, grupo: string, coordinaciones: list<string>, modulo: string|null}|null */
    public static function equipo(string $clave): ?array
    {
        return self::equipos()[$clave] ?? null;
    }

    public static function nombre(string $clave): string
    {
        return self::equipo($clave)['nombre'] ?? $clave;
    }

    /**
     * Equipos en los que se capturan estatus y reportes (los que no tienen módulo propio).
     *
     * @return list<string>
     */
    public static function capturables(?string $grupo = null): array
    {
        return array_keys(array_filter(
            self::equipos(),
            fn (array $equipo) => $equipo['modulo'] === null && ($grupo === null || $equipo['grupo'] === $grupo),
        ));
    }
}
