<?php
declare(strict_types=1);

namespace App\Core;

/** Revisa lo que llega de los formularios y lo devuelve limpio. */
final class Validar
{
    public const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    public static function texto(mixed $v, string $que, int $max, bool $obligatorio = true): string
    {
        $s = is_scalar($v) ? trim((string) $v) : '';
        if (!mb_check_encoding($s, 'UTF-8')) {
            throw new ErrorUsuario("Revisa $que.");
        }
        $s = preg_replace('/[^\S\n]+/u', ' ', str_replace("\r", '', $s));
        if ($obligatorio && $s === '') {
            throw new ErrorUsuario("Escribe $que.");
        }
        if (mb_strlen($s) > $max) {
            throw new ErrorUsuario("Usa máximo $max caracteres en $que.");
        }
        return $s;
    }

    public static function telefono(mixed $v, bool $obligatorio = true): string
    {
        $s = self::texto($v, 'el teléfono', 25, $obligatorio);
        $n = strlen(preg_replace('/\D/', '', $s));
        if ($s !== '' && (!preg_match('/^[+\d ().-]+$/', $s) || $n < 7 || $n > 15)) {
            throw new ErrorUsuario('Revisa el teléfono: debe tener entre 7 y 15 números.');
        }
        return $s;
    }

    public static function correo(mixed $v): string
    {
        $s = mb_strtolower(self::texto($v, 'tu correo', 120));
        return filter_var($s, FILTER_VALIDATE_EMAIL) ? $s : throw new ErrorUsuario('Revisa el correo.');
    }

    public static function clave(mixed $v): string
    {
        // bcrypt solo tiene en cuenta los primeros 72 bytes.
        if (!is_string($v) || mb_strlen($v) < 8 || strlen($v) > 72) {
            throw new ErrorUsuario('La contraseña debe tener entre 8 y 72 caracteres.');
        }
        return $v;
    }

    /** Pesos colombianos sin centavos. Acepta "25.000", "$25.000" o "25000". */
    public static function pesos(mixed $v): int
    {
        $s = is_scalar($v) ? preg_replace('/[\s$.,]/', '', (string) $v) : '';
        return preg_match('/^\d{1,9}$/', $s) ? (int) $s : throw new ErrorUsuario('Escribe un valor válido en pesos.');
    }

    public static function entero(mixed $v, int $min, int $max, string $error): int
    {
        $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $n === false ? throw new ErrorUsuario($error) : $n;
    }

    public static function esFecha(mixed $v): bool
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $p) && checkdate((int) $p[2], (int) $p[3], (int) $p[1]);
    }

    public static function fecha(mixed $v): string
    {
        return self::esFecha($v) ? $v : throw new ErrorUsuario('Elige una fecha válida.');
    }

    /** Lista de fechas sin repetir. */
    public static function fechas(mixed $v): array
    {
        $f = array_values(array_unique(array_filter(is_array($v) ? $v : [], self::esFecha(...))));
        sort($f);
        return array_slice($f, 0, 200);
    }

    /** Convierte los campos de horario en [dia => [abre, cierra, descanso_inicio, descanso_fin]]. */
    public static function horario(mixed $v): array
    {
        $minutos = fn ($h) => is_string($h) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $h, $p) ? $p[1] * 60 + $p[2] : null;
        $horario = [];
        foreach (self::DIAS as $dia => $nombre) {
            $d = is_array($v) && is_array($v[$dia] ?? null) ? $v[$dia] : [];
            if (empty($d['abierto'])) {
                continue;
            }
            [$abre, $cierra, $di, $df] = array_map($minutos, [$d['abre'] ?? '', $d['cierra'] ?? '', $d['descanso_inicio'] ?? '', $d['descanso_fin'] ?? '']);
            if ($abre === null || $cierra === null || $abre >= $cierra) {
                throw new ErrorUsuario("El $nombre, la hora de cierre debe ser después de la de apertura.");
            }
            if (($di === null) !== ($df === null)) {
                throw new ErrorUsuario("El $nombre, completa el inicio y el fin del descanso.");
            }
            if ($di !== null && ($di >= $df || $di < $abre || $df > $cierra)) {
                throw new ErrorUsuario("El $nombre, el descanso debe quedar dentro del horario.");
            }
            $horario[$dia] = ['abre' => $abre, 'cierra' => $cierra, 'descanso_inicio' => $di, 'descanso_fin' => $df];
        }
        return $horario;
    }
}
