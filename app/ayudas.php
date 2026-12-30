<?php
declare(strict_types=1);

// Funciones cortas que usan las vistas.
use App\Core\Config;
use App\Core\Vista;

/** Escapa el texto antes de ponerlo en el HTML. Úsala siempre. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $ruta = ''): string
{
    return Config::get('url') . $ruta;
}
/** Agrega la fecha del archivo, para que el navegador no use una versión vieja. */
function recurso(string $archivo): string
{
    return url("/assets/$archivo") . '?v=' . @filemtime(RAIZ . "/public/assets/$archivo");
}
function parte(string $nombre, array $datos = []): string
{
    return Vista::crear("partes/$nombre", $datos);
}
function es_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}
function dinero(int|string $v): string
{
    return '$' . number_format((int) $v, 0, ',', '.');
}
function hora(int|string $m): string
{
    $m = (int) $m;
    return ((intdiv($m, 60) % 12) ?: 12) . ':' . sprintf('%02d', $m % 60) . "\u{a0}" . ($m < 720 ? "a.\u{a0}m." : "p.\u{a0}m.");
}
/** 570 pasa a "09:30", como lo pide el campo de hora. */
function hora_campo(int|string|null $m): string
{
    return $m === null ? '' : sprintf('%02d:%02d', intdiv((int) $m, 60), (int) $m % 60);
}
function duracion(int|string $m): string
{
    $m = (int) $m;
    return $m < 60 ? "$m min" : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '');
}
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
function dia_semana(string $fecha): int
{
    return (int) date('w', strtotime("$fecha 12:00"));
}
function sumar_dias(string $fecha, int $n): string
{
    return date('Y-m-d', strtotime("$fecha 12:00 " . sprintf('%+d', $n) . ' days'));
}
/** "17 de enero de 2027" */
function fecha_larga(string $f): string
{
    return (int) substr($f, 8) . ' de ' . MESES[(int) substr($f, 5, 2)] . ' de ' . substr($f, 0, 4);
}
/** "17 ene 2027" */
function fecha_corta(string $f): string
{
    return (int) substr($f, 8) . ' ' . mb_substr(MESES[(int) substr($f, 5, 2)], 0, 3) . ' ' . substr($f, 0, 4);
}
/** "Jueves, 31 de diciembre" */
function fecha_dia(string $f): string
{
    return mayuscula(DIAS[dia_semana($f)]) . ', ' . (int) substr($f, 8) . ' de ' . MESES[(int) substr($f, 5, 2)];
}
function mayuscula(string $s): string
{
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}
function iniciales(string $nombre): string
{
    return mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($nombre)), 0, 2))));
}
function lugar(array $b): string
{
    return implode(', ', array_filter([$b['direccion'], $b['ciudad']]));
}
/** Número como lo pide WhatsApp; vacío si no es claro. Un celular colombiano de 10 dígitos lleva el 57. */
function numero_whatsapp(string $tel): string
{
    $d = preg_replace('/\D/', '', $tel);
    if (preg_match('/^3\d{9}$/', $d)) {
        return "57$d";
    }
    $internacional = str_starts_with(trim($tel), '+') && strlen($d) > 9 && strlen($d) < 16;
    return preg_match('/^573\d{9}$/', $d) || $internacional ? $d : '';
}
function enlace_whatsapp(string $tel, string $texto): string
{
    return 'https://wa.me/' . numero_whatsapp($tel) . '?text=' . rawurlencode($texto);
}
function icono(string $n): string
{
    $trazos = [
        'cal' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 2.8V7M16 2.8V7"/>',
        'tag' => '<path d="M12.2 3.5H20.5v8.3l-8.7 8.7-8.3-8.3z"/><circle cx="16.3" cy="7.7" r="1.2"/>',
        'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.8 20c.4-4 2.7-6 6.2-6s5.800 2 6.200 6M15.500 4.900a3.500 3.500 0 0 1 0 6.200M17.500 14.500c2.200.7 3.400 2.500 3.700 5.500"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.300l3.400 2"/>',
        'shop' => '<path d="M4 10v10.500h16V10M3 9.500l2-6h14l2 6zM9.500 20.500V14h5v6.500"/>',
        'find' => '<circle cx="10.8" cy="10.8" r="6.8"/><path d="M16 16l4.800 4.800"/>',
        'next' => '<path d="M9 5l7 7-7 7"/>', 'prev' => '<path d="M15 5l-7 7 7 7"/>',
        'check' => '<path d="M4.500 12.500l5 5 10-11"/>', 'close' => '<path d="M5.500 5.500l13 13M18.500 5.500l-13 13"/>',
        'share' => '<path d="M12 15V3.500M8 7l4-4 4 4M5.500 11.500V20h13v-8.500"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . $trazos[$n] . '</svg>';
}
