<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\Modelo;

final class Barbero extends Modelo
{
    protected const TABLA = 'barberos_motilapp';

    /** Cada barbero trae 'servicios' con los que hace; todos, si todos_servicios es 1. */
    public static function lista(int $barberiaId, bool $soloActivos = false): array
    {
        $filas = BaseDatos::todas('SELECT * FROM barberos_motilapp WHERE barberia_id = ?' . ($soloActivos ? ' AND activo = 1' : '') . ' ORDER BY id', [$barberiaId]);
        foreach ($filas as &$b) {
            $b['servicios'] = self::servicios((int) $b['id']);
        }
        return $filas;
    }

    public static function servicios(int $id): array
    {
        return array_map('intval', array_column(BaseDatos::todas('SELECT servicio_id FROM barbero_servicio_motilapp WHERE barbero_id = ?', [$id]), 'servicio_id'));
    }

    public static function queHacen(int $barberiaId, int $servicioId): array
    {
        return BaseDatos::todas(
            'SELECT * FROM barberos_motilapp b WHERE barberia_id = ? AND activo = 1
             AND (todos_servicios = 1 OR EXISTS (SELECT 1 FROM barbero_servicio_motilapp x WHERE x.barbero_id = b.id AND x.servicio_id = ?)) ORDER BY id',
            [$barberiaId, $servicioId]
        );
    }

    public static function guardarServicios(int $id, array $servicios): void
    {
        BaseDatos::ejecutar('DELETE FROM barbero_servicio_motilapp WHERE barbero_id = ?', [$id]);
        foreach ($servicios as $s) {
            BaseDatos::ejecutar('INSERT INTO barbero_servicio_motilapp (barbero_id, servicio_id) VALUES (?, ?)', [$id, $s]);
        }
    }
}
