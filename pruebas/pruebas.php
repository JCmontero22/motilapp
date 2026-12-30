<?php
// Comprueba las reglas del negocio. Necesita una base de datos aparte cuyo nombre termine en _pruebas,
// con database/esquema.sql importado; ponla en config.php y ejecuta: php pruebas/pruebas.php
declare(strict_types=1);

use App\Core\BaseDatos;
use App\Core\Config;
use App\Core\ErrorUsuario;
use App\Core\Validar;
use App\Models\Barberia;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\Servicio;
use App\Services\Agenda;
use App\Services\Calendario;
use App\Services\Suscripcion;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/arranque.php';
str_ends_with(Config::get('db')['nombre'], '_pruebas') || exit("Por seguridad, solo corre en una base de datos que termine en _pruebas.\n");

$cliente = fn (string $tel) => ['cliente' => 'Cliente', 'telefono' => $tel, 'nota' => ''];

// Un cliente más en la prueba de reservas simultáneas: espera la señal e intenta la misma hora.
if (($argv[1] ?? '') === 'reservar') {
    [, , $b, $s, $r, $fecha, $inicio, $tel, $cuando] = $argv;
    $barberia = Barberia::buscar((int) $b);
    time_sleep_until((float) $cuando);
    try {
        (new Agenda())->reservar($barberia, (int) $s, $r ? (int) $r : null, $fecha, (int) $inicio, $cliente($tel));
        exit('si');
    } catch (ErrorUsuario $e) {
        exit($e->getMessage());
    }
}

$bien = $mal = 0;
function revisar(string $que, bool $ok): void
{
    global $bien, $mal;
    $ok ? $bien++ : $mal++;
    if (!$ok) {
        echo "FALLA: $que\n";
    }
}
function rechaza(callable $f, string $parte = ''): bool
{
    try {
        $f();
    } catch (ErrorUsuario $e) {
        return $parte === '' || str_contains($e->getMessage(), $parte);
    }
    return false;
}

BaseDatos::ejecutar('DELETE FROM barberias_motilapp');
$hoy = Suscripcion::hoy();
$dia = ['abre' => 540, 'cierra' => 1140, 'descanso_inicio' => 780, 'descanso_fin' => 840];
$nueva = function (string $nombre) use ($hoy, $dia): array {
    $id = Barberia::crear(['nombre' => $nombre, 'slug' => Barberia::slugLibre($nombre), 'ciudad' => 'Centro', 'pagado_hasta' => sumar_dias($hoy, 15), 'creada_en' => $hoy]);
    Barberia::guardarHorario($id, null, array_fill(0, 7, $dia));
    return Barberia::buscar($id);
};
$agenda = new Agenda();
$b = $nueva('La Ñapa & Hijos');
$id = (int) $b['id'];
$corte = Servicio::crear(['barberia_id' => $id, 'nombre' => 'Corte', 'precio' => 25000, 'duracion' => 45]);
$barba = Servicio::crear(['barberia_id' => $id, 'nombre' => 'Barba', 'precio' => 15000, 'duracion' => 30]);
$ana = Barbero::crear(['barberia_id' => $id, 'nombre' => 'Ana']);
$leo = Barbero::crear(['barberia_id' => $id, 'nombre' => 'Leo', 'todos_servicios' => 0]);
Barbero::guardarServicios($leo, [$barba]);
$f = sumar_dias($hoy, 3);

// Horas libres
revisar('enlace sin tildes', $b['slug'] === 'la-napa-hijos');
$h = $agenda->horas($b, $corte, $ana, $f);
revisar('abre a las 9 y cada 15 minutos', $h[0] === 540 && $h[1] === 555);
revisar('respeta el descanso', in_array(735, $h, true) && !in_array(750, $h, true) && !in_array(825, $h, true) && in_array(840, $h, true));
revisar('la cita completa cabe antes de cerrar', end($h) === 1095);
revisar('hoy no ofrece horas pasadas', Agenda::libres(array_fill(0, 7, $dia), array_fill(0, 7, $dia), 30, $f, [], ['fecha' => $f, 'minuto' => 900])[0] === 915);
revisar('ni fechas pasadas ni a más de 60 días', !$agenda->horas($b, $corte, $ana, sumar_dias($hoy, -1)) && !$agenda->horas($b, $corte, $ana, sumar_dias($hoy, 61)));
revisar('Leo no hace cortes', rechaza(fn () => $agenda->horas($b, $corte, $leo, $f), 'no está disponible'));

// Cruces
$token = $agenda->reservar($b, $corte, $ana, $f, 600, $cliente('300 111 0001'));
$h = $agenda->horas($b, $barba, $ana, $f);
revisar('la cita ocupa toda su duración', in_array(570, $h, true) && !array_intersect([585, 600, 615, 630], $h) && in_array(645, $h, true));
revisar('misma hora y barbero: rechazada', rechaza(fn () => $agenda->reservar($b, $corte, $ana, $f, 600, $cliente('300 111 0002')), 'se acaba de ocupar'));
revisar('cruce parcial: rechazado', rechaza(fn () => $agenda->reservar($b, $barba, $ana, $f, 585, $cliente('300 111 0002'))));
revisar('con otro barbero sí se puede', (bool) $agenda->reservar($b, $barba, $leo, $f, 600, $cliente('300 111 0002')));
$tk = $agenda->reservar($b, $barba, null, $f, 660, $cliente('300 111 0003'));
revisar('hora inventada: rechazada', rechaza(fn () => $agenda->reservar($b, $corte, $ana, $f, 607, $cliente('300 111 0009'))));
$cita = Cita::porToken($token);
Cita::actualizar((int) $cita['id'], ['estado' => Cita::CANCELADA]);
revisar('cancelar libera la hora', in_array(600, $agenda->horas($b, $corte, $ana, $f), true));
$agenda->reservar($b, $barba, $ana, $f, 630, $cliente('300 111 0004'));
revisar('recuperar detecta el cruce', Cita::seCruza(Cita::porToken($token)));

// Muchas reservas exactamente a la vez, para la misma hora
foreach ([[$corte, $ana, 1], [$barba, 0, 2]] as $caso => [$serv, $barb, $esperadas]) {
    $fecha = sumar_dias($hoy, 5 + $caso);
    $procesos = [];
    $cuando = microtime(true) + 1.5;
    for ($i = 0; $i < 20; $i++) {
        $p = proc_open([PHP_BINARY, __FILE__, 'reservar', (string) $id, (string) $serv, (string) $barb, $fecha, '600', "300222$caso" . sprintf('%03d', $i), (string) $cuando], [1 => ['pipe', 'w']], $tubos);
        $procesos[] = [$p, $tubos[1]];
    }
    $salidas = array_map(function ($x) { $s = stream_get_contents($x[1]); proc_close($x[0]); return $s; }, $procesos);
    $cuenta = array_count_values($salidas);
    revisar("20 a la vez: solo $esperadas (" . json_encode($cuenta, JSON_UNESCAPED_UNICODE) . ')', ($cuenta['si'] ?? 0) === $esperadas && ($cuenta['Esa hora se acaba de ocupar. Elige otra.'] ?? 0) === 20 - $esperadas);
    revisar('y así quedó en la base de datos', count(Cita::delDia($id, $fecha)) === $esperadas);
}

// Límite por teléfono
foreach ([540, 570, 600, 630] as $t) {
    $agenda->reservar($b, $barba, $ana, sumar_dias($hoy, 8), $t, $cliente('+57 300 333 0000'));
}
revisar('máximo 4 pendientes por teléfono', rechaza(fn () => $agenda->reservar($b, $barba, $ana, sumar_dias($hoy, 9), 600, $cliente('573003330000')), '4 citas pendientes'));

// Cierres y horario propio
Barberia::guardarDiasCerrados($id, null, [sumar_dias($hoy, 10)]);
revisar('día cerrado', !$agenda->horas($b, $corte, $ana, sumar_dias($hoy, 10)));
Barberia::guardarDiasCerrados($id, $ana, [sumar_dias($hoy, 11)]);
revisar('día libre del barbero', !$agenda->horas($b, $barba, $ana, sumar_dias($hoy, 11)) && $agenda->horas($b, $barba, $leo, sumar_dias($hoy, 11)));
Barbero::actualizar($ana, ['horario_propio' => 1]);
Barberia::guardarHorario($id, $ana, array_fill(0, 7, ['abre' => 480, 'cierra' => 720, 'descanso_inicio' => null, 'descanso_fin' => null]));
$h = $agenda->horas($b, $barba, $ana, sumar_dias($hoy, 12));
revisar('horario propio dentro del de la barbería', $h[0] === 540 && end($h) === 690);

// Cada barbería ve solo lo suyo
$otra = $nueva('La Ñapa & Hijos');
revisar('enlace repetido recibe número', $otra['slug'] === 'la-napa-hijos-2');
revisar('servicio de otra barbería', rechaza(fn () => $agenda->horas($otra, $corte, null, $f)));
revisar('registro de otra barbería', rechaza(fn () => Servicio::deBarberia($corte, (int) $otra['id'])) && rechaza(fn () => Cita::deBarberia((int) $cita['id'], (int) $otra['id'])));
revisar('sin servicios no aparece en la lista', array_column(Barberia::disponibles(), 'slug') === ['la-napa-hijos']);
Servicio::eliminar($barba);
revisar('al borrar su único servicio, Leo no pasa a hacer todos', rechaza(fn () => $agenda->horas($b, $corte, $leo, $f)));

// Suscripción
$estado = fn (int $dias, int $pago = 1) => (new Suscripcion(['pagado_hasta' => sumar_dias($hoy, $dias), 'ha_pagado' => $pago]))->estado;
revisar('estados', $estado(0, 0) === 'prueba' && $estado(0) === 'activa' && $estado(-1) === 'plazo' && $estado(-5) === 'plazo' && $estado(-6) === 'pausada');
revisar('fin de mes', Suscripcion::sumarMeses('2027-01-31', 1) === '2027-02-28' && Suscripcion::sumarMeses('2026-12-31', 6) === '2027-06-30');
$vence = $b['pagado_hasta'];
Pago::registrar($id, 1, 50000, '');
revisar('el pago suma desde el vencimiento', Barberia::buscar($id)['pagado_hasta'] === Suscripcion::sumarMeses($vence, 1));
Pago::anularUltimo($id);
revisar('anular devuelve la fecha', Barberia::buscar($id)['pagado_hasta'] === $vence && !Barberia::buscar($id)['ha_pagado']);
Barberia::actualizar($id, ['pagado_hasta' => sumar_dias($hoy, -6)]);
$b = Barberia::buscar($id);
revisar('pausada: no recibe citas ni aparece', !Barberia::disponibles() && rechaza(fn () => $agenda->reservar($b, $corte, $ana, sumar_dias($hoy, 13), 600, $cliente('300 444 0000')), 'no recibe citas'));
Pago::registrar($id, 3, 150000, 'Nequi');
revisar('pausada paga desde hoy', Barberia::buscar($id)['pagado_hasta'] === Suscripcion::sumarMeses($hoy, 3));
Barberia::actualizar($id, ['pagado_hasta' => sumar_dias($hoy, 40)]);
revisar('no anula si cambió la fecha', rechaza(fn () => Pago::anularUltimo($id), 'a mano'));

// Datos
revisar('pesos', Validar::pesos('$25.000') === 25000 && Validar::pesos('0') === 0 && rechaza(fn () => Validar::pesos('-5')) && rechaza(fn () => Validar::pesos('')));
revisar('teléfonos', rechaza(fn () => Validar::telefono('12345')) && rechaza(fn () => Validar::telefono('300<b>1234567')) && Validar::telefono('+57 300 123 4567') !== '');
revisar('whatsapp', numero_whatsapp('300 123 4567') === '573001234567' && numero_whatsapp('+1 415 555 0100') === '14155550100' && numero_whatsapp('555 0142') === '');
revisar('horario al revés', rechaza(fn () => Validar::horario([1 => ['abierto' => 1, 'abre' => '18:00', 'cierra' => '09:00']]), 'lunes'));
revisar('horas', hora(0) === "12:00\u{a0}a.\u{a0}m." && hora(750) === "12:30\u{a0}p.\u{a0}m." && hora_campo(570) === '09:30');
$ics = Calendario::ics(['fecha' => '2027-01-05', 'inicio' => 600] + Cita::porToken($tk), $b);
revisar('calendario en UTC con aviso', str_contains($ics, 'DTSTART:20270105T150000Z') && str_contains($ics, 'TRIGGER:-PT1H'));

BaseDatos::ejecutar('DELETE FROM barberias_motilapp');
echo "$bien pruebas bien, $mal con fallas.\n";
exit($mal ? 1 : 0);
