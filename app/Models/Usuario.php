<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\Config;
use App\Core\Modelo;
use App\Core\Sesion;

final class Usuario extends Modelo
{
    protected const TABLA = 'usuarios_motilapp';

    public static function porCorreo(string $correo): ?array
    {
        return BaseDatos::una('SELECT * FROM usuarios_motilapp WHERE correo = ?', [$correo]);
    }

    public static function comprobar(string $correo, string $clave): ?array
    {
        $u = self::porCorreo($correo);
        // Se verifica siempre algo, para no revelar por el tiempo si el correo existe.
        $ok = password_verify($clave, $u['clave'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return $u && $ok ? $u : null;
    }

    /** Al cambiar la clave, las sesiones abiertas con la anterior dejan de servir. */
    public static function enSesion(): ?array
    {
        $u = Sesion::get('usuario_id') ? self::buscar((int) Sesion::get('usuario_id')) : null;
        return $u && hash_equals(self::sello($u['clave']), (string) Sesion::get('sello')) ? $u : null;
    }

    public static function abrirSesion(array $u): void
    {
        Sesion::entrar(['usuario_id' => (int) $u['id'], 'sello' => self::sello($u['clave'])]);
    }

    // El administrador vive en config.php, no en la base de datos.
    public static function correoAdmin(): string
    {
        return mb_strtolower(trim((string) (Config::get('admin')['correo'] ?? '')));
    }

    public static function entrarComoAdmin(string $correo, string $clave): bool
    {
        $real = (string) (Config::get('admin')['clave'] ?? '');
        if ($correo === '' || $correo !== self::correoAdmin() || mb_strlen($real) < 12) {
            return false;
        }
        // install.php la guarda cifrada; si la escribiste a mano, se compara tal cual.
        if (!(password_get_info($real)['algo'] ? password_verify($clave, $real) : hash_equals($real, $clave))) {
            return false;
        }
        Sesion::entrar(['admin' => self::sello($real)]);
        return true;
    }

    public static function esAdmin(): bool
    {
        $clave = (string) (Config::get('admin')['clave'] ?? '');
        return mb_strlen($clave) >= 12 && is_string(Sesion::get('admin')) && hash_equals(self::sello($clave), Sesion::get('admin'));
    }

    private static function sello(string $clave): string
    {
        return hash('sha256', "motilapp|$clave");
    }
}
