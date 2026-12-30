<?php
declare(strict_types=1);

namespace App\Core;

/** La sesión solo se crea al entrar; quien visita la página o reserva no la necesita. */
final class Sesion
{
    private const NOMBRE = 'motilapp';
    private const DURACION = 86400 * 30;
    private static string $csrf = '';

    public static function iniciar(): void
    {
        self::$csrf = $_COOKIE['motilapp_csrf'] ?? '';
        if (!is_string(self::$csrf) || !preg_match('/^[a-f0-9]{64}$/', self::$csrf)) {
            self::$csrf = bin2hex(random_bytes(32));
            setcookie('motilapp_csrf', self::$csrf, self::opciones() + ['expires' => 0]);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) self::DURACION);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        // Carpeta propia: en un hosting compartido, otros sitios podrían borrar las sesiones de la carpeta común.
        session_save_path(RAIZ . '/almacen/sesiones');
        session_name(self::NOMBRE);
        session_set_cookie_params(self::opciones() + ['lifetime' => self::DURACION]);
        session_cache_limiter('');
        if (isset($_COOKIE[self::NOMBRE])) {
            session_start();
        }
    }

    private static function opciones(): array
    {
        return ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => str_starts_with(Config::get('url'), 'https://')];
    }

    /** Cambia el identificador al entrar, para que nadie reutilice uno anterior. */
    public static function entrar(array $datos): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION = $datos;
    }

    public static function salir(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        setcookie(self::NOMBRE, '', self::opciones() + ['expires' => 1]);
    }

    public static function get(string $clave): mixed
    {
        return $_SESSION[$clave] ?? null;
    }

    public static function csrf(): string
    {
        return self::$csrf;
    }

    /** Impide que otro sitio envíe acciones usando la sesión abierta de la persona. */
    public static function comprobarCsrf(): void
    {
        if (!hash_equals(self::$csrf, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            throw new ErrorUsuario('La página estuvo abierta mucho tiempo. Recárgala e intenta de nuevo.', 419);
        }
    }
}
