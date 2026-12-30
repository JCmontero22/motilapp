<section class="hero"><?= parte('peine') ?><div class="wrap"><div class="t"><h1>Reserva tu cita en la barbería</h1><p>Elige servicio, barbero y hora. Sin llamadas ni esperas.</p>
<div class="find"><?= icono('find') ?><input id="buscar" type="search" placeholder="Barbería, zona o servicio" aria-label="Busca una barbería" autocomplete="off"></div></div></div></section>
<section class="sec wrap"><h2>Barberías</h2>
<div class="cards" id="lista"><?php foreach ($barberias as $b): ?>
<a class="card" href="<?= url('/' . e($b['slug'])) ?>" data-texto="<?= e("{$b['nombre']} {$b['ciudad']} {$b['direccion']} {$b['servicios']}") ?>"><?= parte('mono', ['b' => $b]) ?><span><h3><?= e($b['nombre']) ?></h3><small><?= e(implode(', ', array_filter([$b['ciudad'], $b['direccion']]))) ?></small><small><?= $b['barberos'] == 1 ? '1 barbero' : e($b['barberos']) . ' barberos' ?>, desde <?= dinero($b['desde']) ?></small></span><?= icono('next') ?></a>
<?php endforeach ?></div>
<p class="mute" id="vacio" style="margin-top:16px" <?= $barberias ? 'hidden' : '' ?>><?= $barberias ? 'Ninguna barbería coincide con tu búsqueda.' : 'Todavía no hay barberías con servicios y barberos registrados.' ?></p></section>
<section class="own sec"><div class="wrap"><div><h2>¿Tienes una barbería?</h2><p>Registra tus barberos, servicios, horarios y precios, y comparte tu enlace para recibir citas.</p></div><a class="btn" href="<?= url('/registro') ?>">Registrar mi barbería</a></div></section>
