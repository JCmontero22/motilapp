<?php
// Carga barberías inventadas para probar en tu computador: php bin/ejemplo.php
declare(strict_types=1);

use App\Models\Barberia;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Services\Agenda;
use App\Services\Suscripcion;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/arranque.php';
if (App\Core\BaseDatos::valor('SELECT COUNT(*) FROM barberias_motilapp')) {
    exit("Ya hay barberías registradas: no se cargó nada.\n");
}
$hoy = Suscripcion::hoy();
$lista = [
    ['La Navaja', 'Centro', 'Calle 8 # 12-40', '555 0142', '#23262d', 17, 1, ['Andrés Mejía', 'Camilo Ríos', 'Laura Peña']],
    ['Don Tijeras', 'Norte', 'Carrera 15 # 90-12', '555 0177', '#1d3a5f', -2, 1, ['Mario Duarte']],
    ['El Mono Barbería', 'Sur', 'Avenida 3 # 4-21', '', '#7a1f2b', 9, 0, ['Kevin Mora', 'Julián Sosa']],
    ['Filo Fino', 'Occidente', '', '', '#2c4a3e', -20, 1, ['Óscar Gil']],
];
foreach ($lista as $n => [$nombre, $ciudad, $dir, $tel, $color, $dias, $pago, $barberos]) {
    $slug = Barberia::slugLibre($nombre);
    $id = Barberia::crear(['nombre' => $nombre, 'slug' => $slug, 'ciudad' => $ciudad, 'direccion' => $dir, 'telefono' => $tel, 'color' => $color,
        'descripcion' => $n ? '' : 'Cortes clásicos y modernos, barba y afeitado con toalla caliente.', 'pagado_hasta' => sumar_dias($hoy, $dias), 'ha_pagado' => $pago, 'creada_en' => sumar_dias($hoy, -60)]);
    Barberia::guardarHorario($id, null, array_fill(1, 6, ['abre' => 540, 'cierra' => 1140, 'descanso_inicio' => null, 'descanso_fin' => null]));
    Usuario::crear(['barberia_id' => $id, 'correo' => "$slug@example.com", 'clave' => password_hash('ejemplo-123', PASSWORD_BCRYPT)]);
    $servicios = [];
    foreach ([['Corte', 25000, 30, 'Tijera o máquina'], ['Degradado', 30000, 45, ''], ['Barba', 18000, 30, 'Con toalla caliente'], ['Corte y barba', 40000, 60, '']] as [$s, $precio, $dur, $desc]) {
        $servicios[] = Servicio::crear(['barberia_id' => $id, 'nombre' => $s, 'precio' => $precio, 'duracion' => $dur, 'descripcion' => $desc]);
    }
    foreach ($barberos as $b) {
        Barbero::crear(['barberia_id' => $id, 'nombre' => $b]);
    }
    if ($n === 0) {
        $agenda = new Agenda();
        $b = Barberia::buscar($id);
        foreach (['Nicolás Vera', 'Tomás Rey', 'Iván Cano', 'Samuel Ortiz', 'Mateo Luna'] as $i => $cliente) {
            foreach ([0, 1, 2] as $d) {
                $fecha = sumar_dias($hoy, $d);
                $horas = $agenda->horas($b, $servicios[$i % 4], null, $fecha);
                if ($horas) {
                    $agenda->reservar($b, $servicios[$i % 4], null, $fecha, $horas[($i * 5) % count($horas)], ['cliente' => $cliente, 'telefono' => "555 01$i$d"]);
                }
            }
        }
    }
}
App\Models\Ajuste::guardar(['como_pagar' => 'Nequi 300 000 0000, a nombre de Motilapp.']);
echo "Listo. Entra con la-navaja@example.com y la clave ejemplo-123\n";
