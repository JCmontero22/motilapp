<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;

/** Precio de la mensualidad y datos para que te paguen. */
final class Ajuste
{
    public static function todos(): array
    {
        return array_column(BaseDatos::todas('SELECT clave, valor FROM ajustes_motilapp'), 'valor', 'clave') + ['precio' => '50000', 'como_pagar' => '', 'whatsapp' => ''];
    }

    public static function guardar(array $datos): void
    {
        foreach ($datos as $clave => $valor) {
            BaseDatos::ejecutar('REPLACE INTO ajustes_motilapp (clave, valor) VALUES (?, ?)', [$clave, (string) $valor]);
        }
    }
}
