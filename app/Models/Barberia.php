<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;
use App\Services\Suscripcion;

final class Barberia extends Modelo
{
    protected const TABLA = 'barberias_motilapp';
    public const COLORES = ['#23262d', '#7a1f2b', '#1d3a5f', '#2c4a3e', '#5a4334', '#48406b'];
    /** Enlaces que usa la propia página. */
    private const RESERVADOS = ['admin', 'panel', 'entrar', 'salir', 'registro', 'olvide', 'restablecer', 'cita', 'citas', 'horas', 'reservar',
        'assets', 'logos', 'public', 'app', 'config', 'database', 'bin', 'pruebas', 'index', 'motilapp'];

    public static function porSlug(string $slug): array
    {
        return BaseDatos::una('SELECT * FROM barberias_motilapp WHERE slug = ?', [$slug]) ?? throw new ErrorUsuario('No encontramos esa barbería.', 404);
    }

    /** Lee la barbería y la bloquea hasta que termine la transacción. */
    public static function bloquear(int $id): array
    {
        return BaseDatos::una('SELECT * FROM barberias_motilapp WHERE id = ? FOR UPDATE', [$id]) ?? throw new ErrorUsuario('Esa barbería ya no existe.', 404);
    }

    /** Barberías con la suscripción vigente y al menos un servicio que alguien haga. */
    public static function disponibles(): array
    {
        return BaseDatos::todas(
            'SELECT b.*, MIN(s.precio) AS desde, COUNT(DISTINCT r.id) AS barberos, GROUP_CONCAT(DISTINCT s.nombre SEPARATOR " ") AS servicios
             FROM barberias_motilapp b
             JOIN servicios_motilapp s ON s.barberia_id = b.id AND s.activo = 1
             JOIN barberos_motilapp r ON r.barberia_id = b.id AND r.activo = 1
              AND (r.todos_servicios = 1 OR EXISTS (SELECT 1 FROM barbero_servicio_motilapp x WHERE x.barbero_id = r.id AND x.servicio_id = s.id))
             WHERE b.pagado_hasta >= ?
             GROUP BY b.id ORDER BY b.nombre',
            [sumar_dias(Suscripcion::hoy(), -Suscripcion::DIAS_PLAZO)]
        );
    }

    public static function slugLibre(string $nombre): string
    {
        $base = self::hacerSlug($nombre);
        if (strlen($base) < 3) {
            $base = 'barberia';
        }
        for ($slug = $base, $i = 2; in_array($slug, self::RESERVADOS, true) || self::slugOcupado($slug); $i++) {
            $slug = "$base-$i";
        }
        return $slug;
    }

    public static function validarSlug(mixed $texto, int $propia): string
    {
        $slug = self::hacerSlug(is_string($texto) ? $texto : '');
        if (strlen($slug) < 3 || in_array($slug, self::RESERVADOS, true)) {
            throw new ErrorUsuario('Elige otro enlace: mínimo 3 letras o números.');
        }
        if (self::slugOcupado($slug, $propia)) {
            throw new ErrorUsuario('Ese enlace ya lo usa otra barbería.');
        }
        return $slug;
    }

    private static function slugOcupado(string $slug, int $menos = 0): bool
    {
        return (bool) BaseDatos::valor('SELECT COUNT(*) FROM barberias_motilapp WHERE slug = ? AND id <> ?', [$slug, $menos]);
    }

    private static function hacerSlug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-'), 0, 40), '-');
    }

    /** Horario de la barbería o, si se indica, el propio de un barbero: [dia => fila]. */
    public static function horario(int $id, ?int $barberoId = null): array
    {
        $filas = BaseDatos::todas('SELECT dia, abre, cierra, descanso_inicio, descanso_fin FROM horarios_motilapp WHERE barberia_id = ? AND barbero_id <=> ?', [$id, $barberoId]);
        return array_column($filas, null, 'dia');
    }

    public static function guardarHorario(int $id, ?int $barberoId, array $horario): void
    {
        BaseDatos::ejecutar('DELETE FROM horarios_motilapp WHERE barberia_id = ? AND barbero_id <=> ?', [$id, $barberoId]);
        foreach ($horario as $dia => $h) {
            BaseDatos::ejecutar(
                'INSERT INTO horarios_motilapp (barberia_id, barbero_id, dia, abre, cierra, descanso_inicio, descanso_fin) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$id, $barberoId, $dia, $h['abre'], $h['cierra'], $h['descanso_inicio'], $h['descanso_fin']]
            );
        }
    }

    public static function diasCerrados(int $id, ?int $barberoId = null): array
    {
        return array_column(BaseDatos::todas('SELECT fecha FROM dias_libres_motilapp WHERE barberia_id = ? AND barbero_id <=> ? ORDER BY fecha', [$id, $barberoId]), 'fecha');
    }

    public static function guardarDiasCerrados(int $id, ?int $barberoId, array $fechas): void
    {
        BaseDatos::ejecutar('DELETE FROM dias_libres_motilapp WHERE barberia_id = ? AND barbero_id <=> ?', [$id, $barberoId]);
        foreach ($fechas as $f) {
            BaseDatos::ejecutar('INSERT INTO dias_libres_motilapp (barberia_id, barbero_id, fecha) VALUES (?, ?, ?)', [$id, $barberoId, $f]);
        }
    }

    /** Todas, con su correo y sus citas de los últimos 30 días, para el administrador. */
    public static function paraAdmin(): array
    {
        $hoy = Suscripcion::hoy();
        return BaseDatos::todas(
            'SELECT b.*, u.correo, (SELECT COUNT(*) FROM citas_motilapp c WHERE c.barberia_id = b.id AND c.estado <> "cancelada" AND c.fecha > ? AND c.fecha <= ?) AS recientes
             FROM barberias_motilapp b LEFT JOIN usuarios_motilapp u ON u.barberia_id = b.id ORDER BY b.pagado_hasta, b.id',
            [sumar_dias($hoy, -30), $hoy]
        );
    }
}
