<?php
use App\Models\Cita;

const ALTO = 1.5; // píxeles por minuto en la vista de computador
$vigentes = array_values(array_filter($citas, fn ($c) => $c['estado'] !== Cita::CANCELADA));
$canceladas = array_filter($citas, fn ($c) => $c['estado'] === Cita::CANCELADA);
$conCitas = array_column($vigentes, 'barbero', 'barbero_id');
$activos = array_filter($barberos, fn ($b) => $b['activo']);
// Columnas: barberos activos, y los inactivos o eliminados que tengan citas ese día.
$columnas = array_filter($barberos, fn ($b) => $b['activo'] || isset($conCitas[$b['id']]));
foreach (array_diff_key($conCitas, array_column($barberos, null, 'id')) as $id => $nombre) {
    $columnas[] = ['id' => $id, 'nombre' => $nombre, 'horario' => null, 'libre' => false];
}
$desde = intdiv(min([$dia['abre'] ?? 1440, ...array_column($vigentes, 'inicio')]), 60) * 60;
$hasta = (int) ceil(max([$dia['cierra'] ?? 0, ...array_map(fn ($c) => $c['inicio'] + $c['duracion'], $vigentes)]) / 60) * 60;
$sombra = fn (int $a, int $b) => $b > $a ? '<div class="shut" style="top:' . ($a - $desde) * ALTO . 'px;height:' . ($b - $a) * ALTO . 'px"></div>' : '';
$cerrado = function (array $b) use ($dia, $fecha, $desde, $hasta, $sombra): string {
    $propio = $b['libre'] ? null : ($b['horario'] === null ? $dia : ($b['horario'][dia_semana($fecha)] ?? null));
    if (!$dia || !$propio || max($dia['abre'], $propio['abre']) >= min($dia['cierra'], $propio['cierra'])) {
        return $sombra($desde, $hasta);
    }
    $html = $sombra($desde, max($dia['abre'], $propio['abre'])) . $sombra(min($dia['cierra'], $propio['cierra']), $hasta);
    foreach ([$dia, $propio] as $h) {
        $html .= $h['descanso_inicio'] === null ? '' : $sombra(max($h['descanso_inicio'], $desde), min($h['descanso_fin'], $hasta));
    }
    return $html;
};
$ir = fn (string $f) => url("/panel?fecha=$f");
$clase = [Cita::PENDIENTE => '', Cita::ATENDIDA => 'done', Cita::NO_ASISTIO => 'noshow'];
?>
<div id="agenda">
<div class="dnw"><div class="dn"><h2><?= $fecha === $ahora['fecha'] ? 'Hoy, ' . (int) substr($fecha, 8) . ' de ' . MESES[(int) substr($fecha, 5, 2)] : fecha_dia($fecha) ?></h2><a class="icon" href="<?= $ir(sumar_dias($fecha, -1)) ?>" aria-label="Día anterior"><?= icono('prev') ?></a><a class="icon" href="<?= $ir(sumar_dias($fecha, 1)) ?>" aria-label="Día siguiente"><?= icono('next') ?></a></div>
<div class="dn2"><a class="btn alt sm" href="<?= url('/panel') ?>">Hoy</a><input id="adate" type="date" value="<?= $fecha ?>" data-url="<?= $ir('') ?>" aria-label="Ir a una fecha"></div></div>
<div class="stats"><span><b><?= count($vigentes) ?></b><?= count($vigentes) === 1 ? 'cita' : 'citas' ?></span><span><b><?= dinero(array_sum(array_column(array_filter($vigentes, fn ($c) => $c['estado'] !== Cita::NO_ASISTIO), 'precio'))) ?></b>en servicios</span></div>
<a class="btn new" href="<?= url('/' . e($barberia['slug'])) ?>">Agendar a un cliente</a>
<?php if (!$dia): ?><p class="note">La barbería está cerrada este día.</p><?php endif ?>
<div class="agl" id="aglist">
<?php if (count($activos) > 1): ?><div class="filt"><button data-filtro="" aria-pressed="true">Todos</button><?php foreach ($activos as $b): ?><button data-filtro="<?= $b['id'] ?>" aria-pressed="false"><?= e($b['nombre']) ?></button><?php endforeach ?></div><?php endif ?>
<?php foreach ($vigentes as $c): ?>
<button class="ag" data-ventana="<?= url("/panel/citas/{$c['id']}") ?>" data-de="<?= $c['barbero_id'] ?>"><time><?= hora($c['inicio']) ?><small><?= duracion($c['duracion']) ?></small></time><span><b><?= e($c['cliente']) ?></b><small><?= e($c['servicio']) ?><span class="con"> · <?= e($c['barbero']) ?></span></small></span><?= $c['estado'] === Cita::PENDIENTE ? icono('next') : '<span class="tag ' . $clase[$c['estado']] . '">' . Cita::NOMBRES[$c['estado']] . '</span>' ?></button>
<?php endforeach ?>
<p class="mute" id="sin-citas" style="padding-block:20px" <?= $vigentes ? 'hidden' : '' ?>>No hay citas para mostrar este día.</p></div>
<?php if ($columnas && $desde < $hasta): ?>
<div class="scroll grid"><div class="cal" style="--n:<?= count($columnas) ?>"><span></span><?php foreach ($columnas as $b): ?><h3><?= e($b['nombre']) ?></h3><?php endforeach ?>
<div class="hrs"><?php for ($t = $desde; $t < $hasta; $t += 60): ?><span style="top:<?= ($t - $desde) * ALTO ?>px"><?= ((intdiv($t, 60) % 12) ?: 12) . ($t < 720 ? ' am' : ' pm') ?></span><?php endfor ?></div>
<?php foreach ($columnas as $b): ?>
<div class="col" style="height:<?= ($hasta - $desde) * ALTO ?>px;--h:<?= 60 * ALTO ?>px"><?= $cerrado($b) ?>
<?php if ($fecha === $ahora['fecha'] && $ahora['minuto'] > $desde && $ahora['minuto'] < $hasta): ?><div class="nowl" style="top:<?= ($ahora['minuto'] - $desde) * ALTO ?>px"></div><?php endif ?>
<?php foreach ($vigentes as $c): if ($c['barbero_id'] != $b['id']) continue; ?><button class="ap <?= $clase[$c['estado']] ?>" data-ventana="<?= url("/panel/citas/{$c['id']}") ?>" style="top:<?= ($c['inicio'] - $desde) * ALTO + 1 ?>px;height:<?= max($c['duracion'] * ALTO - 2, 26) ?>px"><b><?= e($c['cliente']) ?></b><?= $c['duracion'] >= 30 ? hora($c['inicio']) . ', ' . e($c['servicio']) : '' ?></button><?php endforeach ?></div>
<?php endforeach ?></div></div>
<?php endif ?>
<?php if ($canceladas): ?><h3 style="margin-top:28px">Canceladas</h3><div class="items"><?php foreach ($canceladas as $c): ?><button class="item" data-ventana="<?= url("/panel/citas/{$c['id']}") ?>"><span><b><?= e($c['cliente']) ?></b><small><?= hora($c['inicio']) ?> · <?= e("{$c['servicio']} · {$c['barbero']}") ?></small></span><?= icono('next') ?></button><?php endforeach ?></div><?php endif ?>
</div>
