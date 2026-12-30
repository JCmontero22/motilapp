<?php
use App\Models\Cita;

$bien = in_array($cita['estado'], [Cita::PENDIENTE, Cita::ATENDIDA], true);
$titulos = [Cita::PENDIENTE => 'Tu cita está confirmada', Cita::CANCELADA => 'Esta cita está cancelada', Cita::ATENDIDA => 'Cita atendida', Cita::NO_ASISTIO => 'No asististe a esta cita'];
?>
<div class="wrap"><div class="ticket"><span class="ok <?= $bien ? '' : 'no' ?>"><?= icono($bien ? 'check' : 'close') ?></span><h1><?= $titulos[$cita['estado']] ?></h1><div class="when"><span><?= fecha_dia($cita['fecha']) ?></span><b><?= hora($cita['inicio']) ?></b></div>
<?= parte('datos', ['filas' => ['Barbería' => $barberia['nombre'], 'Dirección' => lugar($barberia), 'Teléfono' => $barberia['telefono'], 'Servicio' => $cita['servicio'] . ', ' . duracion($cita['duracion']), 'Barbero' => $cita['barbero'], 'A nombre de' => $cita['cliente'], 'Precio' => dinero($cita['precio'])]]) ?>
<?php if ($puedeCancelar): ?><a class="btn" id="cal" target="_blank" rel="noopener" href="<?= e($calendario) ?>">Guardar en mi calendario</a><p class="mute" style="margin-top:-8px">Así tu teléfono te avisa antes de la cita.</p><?php endif ?>
<?php if ($cita['estado'] === Cita::PENDIENTE): ?><p class="mute">Guarda el enlace de esta página: con él puedes ver o cancelar tu cita.</p><?php endif ?>
<div class="row"><a class="btn <?= $puedeCancelar ? 'alt' : '' ?>" href="<?= url('/' . e($barberia['slug'])) ?>"><?= $cita['estado'] === Cita::PENDIENTE ? 'Agendar otra cita' : 'Agendar de nuevo' ?></a>
<?php if ($puedeCancelar): ?><button class="btn bad" data-confirmar="<?= url("/cita/{$cita['token']}/cancelar") ?>" data-titulo="¿Cancelar tu cita?" data-texto="La hora quedará libre para otra persona." data-boton="Sí, cancelar">Cancelar cita</button><?php endif ?></div></div></div>
