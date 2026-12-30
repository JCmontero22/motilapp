<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BaseDatos;
use App\Core\Config;
use App\Core\ErrorUsuario;
use App\Core\Validar;
use PDOException;

/** Crea las tablas en la base de datos de config.php y, si ese archivo no existe, lo escribe. */
final class Instalador
{
    /** Carpeta del sitio en la dirección: vacía en un dominio propio, "/motilapp" en una subcarpeta. */
    public static function base(): string
    {
        return preg_replace('#/public$#', '', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
    }

    public static function direccion(): string
    {
        $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . self::base();
    }

    /** Lo que le falta al hosting para que la página funcione. */
    public static function requisitos(): array
    {
        $faltan = [];
        foreach (['pdo_mysql', 'mbstring'] as $extension) {
            if (!extension_loaded($extension)) {
                $faltan[] = "Activa la extensión $extension de PHP en tu hosting.";
            }
        }
        foreach (['almacen/sesiones', 'public/logos'] as $carpeta) {
            if (!is_dir(RAIZ . "/$carpeta") && !@mkdir(RAIZ . "/$carpeta", 0755, true) || !is_writable(RAIZ . "/$carpeta")) {
                $faltan[] = "Da permiso de escritura (755) a la carpeta $carpeta.";
            }
        }
        return $faltan;
    }

    public static function instalada(): bool
    {
        self::revisarTablasAjenas();
        try {
            // "intentos" es la última tabla del esquema: si está, están todas.
            BaseDatos::valor('SELECT COUNT(*) FROM intentos');
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return false;
            }
            throw self::explicar($e);
        }
    }

    /** Si la base ya tiene una tabla con el mismo nombre pero otras columnas, es de otro sistema: no se instala encima. */
    private static function revisarTablasAjenas(): void
    {
        try {
            $actuales = [];
            foreach (BaseDatos::todas('SELECT table_name AS tabla, column_name AS columna FROM information_schema.columns WHERE table_schema = DATABASE()') as $c) {
                $actuales[$c['tabla']][] = $c['columna'];
            }
        } catch (PDOException $e) {
            throw self::explicar($e);
        }
        preg_match_all('/^CREATE TABLE IF NOT EXISTS (\w+) \((.*?)^\)/ms', (string) file_get_contents(RAIZ . '/database/esquema.sql'), $tablas, PREG_SET_ORDER);
        foreach ($tablas as [, $tabla, $cuerpo]) {
            preg_match_all('/^  ([a-z_]+) [A-Z]/m', $cuerpo, $columnas);
            if (isset($actuales[$tabla]) && array_diff($columnas[1], $actuales[$tabla])) {
                throw new ErrorUsuario("Esa base de datos ya tiene una tabla \"$tabla\" de otro sistema. Crea una base de datos vacía, solo para Motilapp, y cambia el nombre, el usuario y la clave en config/config.php.");
            }
        }
    }

    /** Se puede repetir sin riesgo: solo crea lo que falta y nunca borra. */
    public static function crearTablas(): void
    {
        $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents(RAIZ . '/database/esquema.sql'));
        try {
            foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $orden) {
                BaseDatos::ejecutar($orden);
            }
        } catch (PDOException $e) {
            throw self::explicar($e);
        }
    }

    /** Lee el formulario, prueba la conexión, crea las tablas y escribe config.php. Devuelve el texto si no pudo escribirlo. */
    public static function configurar(array $datos): string
    {
        $url = rtrim(Validar::texto($datos['url'] ?? '', 'la dirección de tu página', 200), '/');
        if (!preg_match('#^https?://[^\s/?\#]+(/[\w./-]*)?$#', $url)) {
            throw new ErrorUsuario('Escribe la dirección completa, con https://');
        }
        $clave = $datos['admin_clave'] ?? '';
        if (!is_string($clave) || mb_strlen($clave) < 12 || strlen($clave) > 72) {
            throw new ErrorUsuario('Tu clave de administrador debe tener entre 12 y 72 caracteres.');
        }
        $config = [
            'url' => $url,
            'db' => [
                'host' => self::parte($datos['host'] ?? '', 'el servidor'),
                'nombre' => self::parte($datos['nombre'] ?? '', 'el nombre de la base de datos'),
                'usuario' => Validar::texto($datos['usuario'] ?? '', 'el usuario de la base de datos', 80),
                'clave' => is_string($datos['clave'] ?? '') ? $datos['clave'] : '',
            ],
            'admin' => ['correo' => Validar::correo($datos['admin_correo'] ?? ''), 'clave' => password_hash($clave, PASSWORD_BCRYPT)],
            'correo_desde' => ($datos['correo_desde'] ?? '') === '' ? '' : Validar::correo($datos['correo_desde']),
            'mostrar_errores' => false,
        ];
        Config::cargar($config);
        if (!self::instalada()) {
            self::crearTablas();
        }
        $texto = "<?php\n// Configuración creada por install.php. La clave de administrador está cifrada;\n// para cambiarla, escribe aquí una nueva de 12 caracteres o más.\nreturn " . var_export($config, true) . ";\n";
        $archivo = RAIZ . '/config/config.php';
        $escrito = @file_put_contents($archivo, $texto) !== false;
        if ($escrito && function_exists('opcache_invalidate')) {
            @opcache_invalidate($archivo, true); // que PHP no siga usando una copia anterior
        }
        return $escrito ? '' : $texto;
    }

    /** Servidor y nombre van en la cadena de conexión: no pueden traer separadores. */
    private static function parte(mixed $v, string $que): string
    {
        $s = Validar::texto($v, $que, 100);
        return preg_match('/^[\w.:-]+$/', $s) ? $s : throw new ErrorUsuario("Revisa $que.");
    }

    private static function explicar(PDOException $e): ErrorUsuario
    {
        error_log((string) $e);
        return new ErrorUsuario(match ((int) ($e->errorInfo[1] ?? $e->getCode())) {
            1045, 1698 => 'La base de datos no aceptó el usuario o la clave.',
            1044 => 'Ese usuario no tiene permiso sobre la base de datos. En tu hosting, agrégalo a la base con todos los privilegios.',
            1049 => 'Esa base de datos no existe. Créala vacía desde el panel de tu hosting; el nombre suele llevar un prefijo.',
            1142 => 'El usuario no tiene permiso para crear tablas. Dale todos los privilegios sobre la base.',
            2002, 2003, 2005, 2006 => 'No encontramos el servidor de la base de datos. En casi todos los hostings es "localhost".',
            default => 'La base de datos respondió con un error: ' . ($e->errorInfo[2] ?? 'sin detalle'),
        });
    }
}
