<?php
use App\Services\Suscripcion;

$css = [Suscripcion::PLAZO => 'grace', Suscripcion::PAUSADA => 'paused'];
$n = fn (string $e) => $cuantas[$e] ?? 0;
?>
<div class="wrap panel" style="padding-bottom:56px"><div class="phead"><h1>Administrar barberías</h1><button class="btn alt sm" data-ventana="<?= url('/admin/plan') ?>">Precio y pago</button></div>
<div class="stats"><span><b><?= $n(Suscripcion::ACTIVA) ?></b>al día</span><span><b><?= $n(Suscripcion::PRUEBA) ?></b>en prueba</span><span><b><?= $n(Suscripcion::PLAZO) + $n(Suscripcion::PAUSADA) ?></b>sin pagar</span><span><b><?= dinero($recibido) ?></b>recibido este mes</span></div>
<div class="find" style="margin-top:0"><?= icono('find') ?><input id="buscar" type="search" placeholder="Nombre, ciudad, correo o teléfono" aria-label="Buscar barbería" style="padding-left:46px"></div>
<div class="filt" id="estados"><?php foreach (['' => 'Todas', Suscripcion::PLAZO => 'Por pagar', Suscripcion::PAUSADA => 'Pausadas', Suscripcion::PRUEBA => 'En prueba', Suscripcion::ACTIVA => 'Al día'] as $k => $t): ?><button data-estado="<?= $k ?>" aria-pressed="<?= $k === '' ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach ?></div>
<div class="items" id="lista"><?php foreach ($barberias as $b): $s = $b['sus']; ?><button class="item" data-ventana="<?= url("/admin/barberias/{$b['id']}") ?>" data-es="<?= $s->estado ?>" data-texto="<?= e("{$b['nombre']} {$b['ciudad']} {$b['correo']} {$b['telefono']}") ?>"><?= parte('mono', ['b' => $b]) ?><span><b><?= e($b['nombre']) ?></b><small><?= $s->faltan < 0 ? 'Venció' : 'Vence' ?> el <?= fecha_corta($s->hasta) ?></small></span><span class="tag <?= $css[$s->estado] ?? '' ?>"><?= Suscripcion::NOMBRES[$s->estado] ?></span></button><?php endforeach ?></div>
<p class="mute" id="vacio" style="padding-block:20px" <?= $barberias ? 'hidden' : '' ?>>No hay barberías para mostrar.</p></div>
