<?php
use App\Services\Suscripcion;

$pestanas = ['agenda' => ['/panel', 'Agenda', 'cal'], 'servicios' => ['/panel/servicios', 'Servicios', 'tag'], 'barberos' => ['/panel/barberos', 'Barberos', 'people'], 'horario' => ['/panel/horario', 'Horario', 'clock'], 'datos' => ['/panel/datos', 'Datos', 'shop']];
$verPlan = $tab === 'plan' ? '' : ' <a href="' . url('/panel/plan') . '">Ver cómo pagar</a>';
$prueba = $sus->estado === Suscripcion::PRUEBA;
$dias = $sus->faltan === 1 ? '1 día' : "$sus->faltan días";
?>
<div class="wrap panel"><div class="phead"><h1><?= e($barberia['nombre']) ?></h1><button class="btn alt sm" data-ventana="<?= url('/panel/compartir') ?>"><?= icono('share') ?>&nbsp;Compartir</button></div>
<nav class="tabs" aria-label="Panel"><?php foreach ($pestanas as $k => [$ruta, $nombre, $ic]): ?><a href="<?= url($ruta) ?>" <?= $k === $tab ? 'aria-current="page"' : '' ?>><?= icono($ic) . $nombre ?></a><?php endforeach ?></nav>
<?php if ($sus->estado === Suscripcion::PAUSADA): ?>
<p class="note bad"><b>Tu página está pausada.</b> No recibe citas nuevas, pero conservas tu agenda y tus datos. Al pagar se reactiva.<?= $verPlan ?></p>
<?php elseif ($sus->estado === Suscripcion::PLAZO): ?>
<p class="note bad"><b>Tu plan venció.</b> Paga antes del <?= fecha_larga($sus->sePausa) ?> para seguir recibiendo citas.<?= $verPlan ?></p>
<?php elseif ($sus->faltan <= 5): ?>
<p class="note"><b><?= $prueba ? 'Tu prueba gratis' : 'Tu plan' ?> <?= match ($sus->faltan) { 0 => 'vence hoy', 1 => 'vence mañana', default => "vence en $dias" } ?>.</b><?= $verPlan ?></p>
<?php elseif ($tab !== 'plan'): ?>
<a class="subs" href="<?= url('/panel/plan') ?>"><i class="<?= $prueba ? 'trial' : '' ?>"></i><span><b><?= $prueba ? 'Prueba gratis' : 'Suscripción activa' ?></b><small><?= $prueba ? "Te quedan $dias, hasta el" : 'Hasta el' ?> <?= fecha_larga($sus->hasta) ?></small></span><?= icono('next') ?></a>
<?php endif ?>
<?php if ($faltaServicio || $faltaBarbero): ?>
<p class="note">Para aparecer en la lista y recibir citas, <?= implode(' y ', array_filter([$faltaServicio ? '<a href="' . url('/panel/servicios') . '">agrega un servicio con su precio</a>' : '', $faltaBarbero ? '<a href="' . url('/panel/barberos') . '">registra un barbero</a>' : ''])) ?>.</p>
<?php endif ?>
<?= $cuerpo ?></div>
