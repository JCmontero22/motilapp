<?php use App\Services\Agenda; $b = $barberia; ?>
<div class="wrap shop"><div><div class="shoph"><?= parte('mono', ['b' => $b]) ?><div><h1><?= e($b['nombre']) ?></h1><p><?= e(lugar($b)) ?><?= $b['telefono'] ? '<br>Teléfono: ' . e($b['telefono']) : '' ?></p></div></div><?php if ($b['descripcion']): ?><p class="about"><?= e($b['descripcion']) ?></p><?php endif ?></div>
<?php if (!$listo): ?>
<div class="book"><h2>No recibe citas en línea por ahora</h2><p class="mute"><?= $b['telefono'] ? 'Comunícate con la barbería al ' . e($b['telefono']) . '.' : 'Comunícate directamente con la barbería.' ?></p></div>
<?php else: ?>
<div class="book" id="steps" data-url="<?= url('/' . e($b['slug'])) ?>">
<div class="prog" role="img" aria-label="Paso 1 de 4"><i class="on"></i><i></i><i></i><i></i></div>
<div class="done" id="elegido" hidden></div>
<section data-paso="0"><h2 tabindex="-1">Elige el servicio</h2><div class="opts"><?php foreach ($servicios as $s): ?>
<button class="opt" data-servicio="<?= $s['id'] ?>" data-resumen="<?= e($s['nombre'] . ', ' . duracion($s['duracion'])) ?>" data-precio="<?= dinero($s['precio']) ?>" aria-pressed="false"><span><b><?= e($s['nombre']) ?></b><small><?= e(implode(' · ', array_filter([duracion($s['duracion']), $s['descripcion']]))) ?></small></span><strong><?= dinero($s['precio']) ?></strong></button>
<?php endforeach ?></div></section>
<section data-paso="1" hidden><h2 tabindex="-1">Elige tu barbero</h2><div class="opts"><?php foreach ($barberos as $r): ?>
<button class="opt" data-barbero="<?= $r['id'] ?>" data-hace="<?= $r['todos_servicios'] ? 'todos' : ',' . implode(',', $r['servicios']) . ',' ?>" data-resumen="<?= e($r['nombre']) ?>" aria-pressed="false"><span class="av" aria-hidden="true"><?= e(iniciales($r['nombre'])) ?></span><span><b><?= e($r['nombre']) ?></b><small><?= e($r['especialidad']) ?></small></span></button>
<?php endforeach ?>
<button class="opt" data-barbero="" data-hace="todos" data-resumen="Cualquiera disponible" aria-pressed="false"><span class="av" aria-hidden="true"><?= icono('people') ?></span><span><b>Cualquiera</b><small>Te asignamos uno que esté libre</small></span></button></div>
<p class="mute" id="sin-barbero" hidden>Ningún barbero ofrece este servicio por ahora. Elige otro.</p></section>
<section data-paso="2" hidden><h2 tabindex="-1">Elige el día y la hora</h2><p class="err" role="alert"></p><div class="days"><?php for ($i = 0; $i <= Agenda::MAX_DIAS; $i++): $d = sumar_dias($hoy, $i); ?>
<button class="day" data-fecha="<?= $d ?>" data-resumen="<?= fecha_dia($d) ?>" aria-label="<?= fecha_dia($d) ?>" aria-pressed="false" <?= isset($horario[dia_semana($d)]) && !in_array($d, $cerrados, true) ? '' : 'disabled' ?>><span><?= $i ? mayuscula(mb_substr(DIAS[dia_semana($d)], 0, 3)) : 'Hoy' ?></span><b><?= (int) substr($d, 8) ?></b><span><?= mb_substr(MESES[(int) substr($d, 5, 2)], 0, 3) ?></span></button>
<?php endfor ?></div><div id="horas" aria-live="polite"></div></section>
<section data-paso="3" hidden><h2 tabindex="-1">Tus datos</h2>
<form id="bookf" class="stackv" data-ajax action="<?= url('/' . e($b['slug']) . '/reservar') ?>"><input type="hidden" name="servicio"><input type="hidden" name="barbero"><input type="hidden" name="fecha"><input type="hidden" name="inicio">
<label class="f">Nombre<input id="customer" name="cliente" autocomplete="name" maxlength="60" required></label><label class="f">Teléfono<input id="phone" name="telefono" type="tel" autocomplete="tel" maxlength="25" required></label><label class="f">Nota para el barbero (opcional)<textarea name="nota" maxlength="200"></textarea></label>
<div class="pay"><p class="err" role="alert"></p><div><span><small>Pagas en el local</small><b id="precio"></b></span><button class="btn" id="confirm">Confirmar cita</button></div></div></form></section>
</div>
<?php endif ?></div>
