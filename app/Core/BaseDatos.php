<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/** Conexión única a MySQL. Todas las consultas usan parámetros, nunca texto pegado. */
final class BaseDatos
{
    private static ?PDO $pdo = null;

    private static function pdo(): PDO
    {
        if (!self::$pdo) {
            $c = Config::get('db');
            self::$pdo = new PDO("mysql:host={$c['host']};dbname={$c['nombre']};charset=utf8mb4", $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        }
        return self::$pdo;
    }

    public static function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $consulta = self::pdo()->prepare($sql);
        $consulta->execute($parametros);
        return $consulta;
    }

    public static function todas(string $sql, array $parametros = []): array
    {
        return self::ejecutar($sql, $parametros)->fetchAll();
    }

    public static function una(string $sql, array $parametros = []): ?array
    {
        return self::ejecutar($sql, $parametros)->fetch() ?: null;
    }

    public static function valor(string $sql, array $parametros = []): mixed
    {
        return self::ejecutar($sql, $parametros)->fetchColumn();
    }

    public static function ultimoId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /** Todo o nada: si algo falla, no queda nada a medias. */
    public static function transaccion(callable $tarea): mixed
    {
        self::pdo()->beginTransaction();
        try {
            $resultado = $tarea();
            self::pdo()->commit();
            return $resultado;
        } catch (\Throwable $e) {
            self::pdo()->rollBack();
            throw $e;
        }
    }
}
