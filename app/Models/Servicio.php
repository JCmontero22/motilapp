<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\Modelo;

final class Servicio extends Modelo
{
    protected const TABLA = 'servicios_motilapp';

    public static function lista(int $barberiaId, bool $soloActivos = false): array
    {
        return BaseDatos::todas('SELECT * FROM servicios_motilapp WHERE barberia_id = ?' . ($soloActivos ? ' AND activo = 1' : '') . ' ORDER BY id', [$barberiaId]);
    }
}
