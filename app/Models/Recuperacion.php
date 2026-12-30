<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;

/** Enlaces para cambiar la contraseña. En la base solo queda la huella del código. */
final class Recuperacion
{
    public static function crear(int $usuarioId): string
    {
        $codigo = bin2hex(random_bytes(32));
        BaseDatos::ejecutar('DELETE FROM recuperaciones_motilapp WHERE usuario_id = ?', [$usuarioId]);
        BaseDatos::ejecutar('INSERT INTO recuperaciones_motilapp (huella, usuario_id, vence) VALUES (?, ?, ?)', [hash('sha256', $codigo), $usuarioId, date('Y-m-d H:i:s', time() + 3600)]);
        return $codigo;
    }

    public static function usuario(mixed $codigo): ?array
    {
        return is_string($codigo) ? BaseDatos::una(
            'SELECT u.* FROM recuperaciones_motilapp r JOIN usuarios_motilapp u ON u.id = r.usuario_id WHERE r.huella = ? AND r.vence > ?',
            [hash('sha256', $codigo), date('Y-m-d H:i:s')]
        ) : null;
    }

    public static function gastar(int $usuarioId): void
    {
        BaseDatos::ejecutar('DELETE FROM recuperaciones_motilapp WHERE usuario_id = ?', [$usuarioId]);
    }
}
