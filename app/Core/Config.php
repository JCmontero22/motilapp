<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $datos = [];

    public static function cargar(array $datos): void
    {
        self::$datos = $datos;
    }

    public static function get(string $clave, mixed $defecto = null): mixed
    {
        return self::$datos[$clave] ?? $defecto;
    }
}
