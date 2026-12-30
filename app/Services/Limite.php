<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;

/** Frena a quien intenta adivinar claves o llenar la agenda: máximo de intentos por IP cada 10 minutos. */
final class Limite
{
    private const MAXIMOS = ['entrar' => 10, 'registro' => 5, 'reservar' => 15, 'cancelar' => 20, 'olvide' => 5, 'restablecer' => 10];

    public static function contar(string $accion): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $desde = time() - 600;
        BaseDatos::ejecutar('DELETE FROM intentos_motilapp WHERE momento < ?', [$desde]);
        BaseDatos::ejecutar('INSERT INTO intentos_motilapp (accion, ip, momento) VALUES (?, ?, ?)', [$accion, $ip, time()]);
        if (BaseDatos::valor('SELECT COUNT(*) FROM intentos_motilapp WHERE accion = ? AND ip = ?', [$accion, $ip]) > self::MAXIMOS[$accion]) {
            throw new ErrorUsuario('Demasiados intentos. Espera unos minutos.', 429);
        }
    }
}
