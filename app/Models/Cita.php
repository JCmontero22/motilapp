<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;
use App\Services\Reloj;

final class Cita extends Modelo
{
    protected const TABLA = 'citas_motilapp';
    public const PENDIENTE = 'pendiente';
    public const ATENDIDA = 'atendida';
    public const NO_ASISTIO = 'no_asistio';
    public const CANCELADA = 'cancelada';
    public const NOMBRES = [self::PENDIENTE => 'Pendiente', self::ATENDIDA => 'Atendida', self::NO_ASISTIO => 'No asistió', self::CANCELADA => 'Cancelada'];

    public static function porToken(string $token): array
    {
        return BaseDatos::una('SELECT * FROM citas_motilapp WHERE token = ?', [$token]) ?? throw new ErrorUsuario('No encontramos esa cita.', 404);
    }

    public static function delDia(int $barberiaId, string $fecha): array
    {
        return BaseDatos::todas('SELECT * FROM citas_motilapp WHERE barberia_id = ? AND fecha = ? ORDER BY inicio, id', [$barberiaId, $fecha]);
    }

    public static function pendientesDeTelefono(int $barberiaId, string $telefono, string $hoy): int
    {
        $digitos = fn ($t) => preg_replace('/\D/', '', $t);
        $filas = BaseDatos::todas('SELECT telefono FROM citas_motilapp WHERE barberia_id = ? AND fecha >= ? AND estado = "pendiente"', [$barberiaId, $hoy]);
        return count(array_filter($filas, fn ($f) => $digitos($f['telefono']) === $digitos($telefono)));
    }

    /** Citas pendientes de un barbero que todavía no empiezan. */
    public static function proximas(int $barberoId, array $ahora): int
    {
        return (int) BaseDatos::valor(
            'SELECT COUNT(*) FROM citas_motilapp WHERE barbero_id = ? AND estado = "pendiente" AND (fecha > ? OR (fecha = ? AND inicio >= ?))',
            [$barberoId, $ahora['fecha'], $ahora['fecha'], $ahora['minuto']]
        );
    }

    public static function puedeCancelar(array $cita, string $zona): bool
    {
        $n = Reloj::en($zona);
        return $cita['estado'] === self::PENDIENTE && ($cita['fecha'] > $n['fecha'] || ($cita['fecha'] === $n['fecha'] && $cita['inicio'] > $n['minuto']));
    }

    /** ¿Otra cita vigente del mismo barbero ocupa ese espacio? */
    public static function seCruza(array $c): bool
    {
        return (bool) BaseDatos::valor(
            'SELECT COUNT(*) FROM citas_motilapp WHERE id <> ? AND barbero_id = ? AND fecha = ? AND estado <> "cancelada" AND inicio < ? AND inicio + duracion > ?',
            [$c['id'], $c['barbero_id'], $c['fecha'], $c['inicio'] + $c['duracion'], $c['inicio']]
        );
    }
}
