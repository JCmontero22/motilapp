<?php
use App\Models\Cita;

$botones = $cita['estado'] === Cita::CANCELADA ? [Cita::PENDIENTE => ['Recuperar cita', 'alt']]
    : array_diff_key([Cita::ATENDIDA => ['Marcar atendida', ''], Cita::NO_ASISTIO => ['No asistió', 'alt'], Cita::PENDIENTE => ['Volver a pendiente', 'alt'], Cita::CANCELADA => ['Cancelar cita', 'bad']], [$cita['estado'] => 1]);
?>
<div class="stackv"><?= parte('titulo', ['titulo' => $cita['cliente']]) ?>
<?= parte('datos', ['filas' => ['Día' => fecha_dia($cita['fecha']), 'Hora' => hora($cita['inicio']) . ' a ' . hora($cita['inicio'] + $cita['duracion']), 'Servicio' => $cita['servicio'], 'Barbero' => $cita['barbero'], 'Precio' => dinero($cita['precio']), 'Teléfono' => $cita['telefono'], 'Nota' => $cita['nota'], 'Estado' => Cita::NOMBRES[$cita['estado']]]]) ?>
<p class="err" role="alert"></p><div class="acts"><?php foreach ($botones as $estado => [$nombre, $clase]): ?><button class="btn <?= $clase ?>" data-post="<?= url("/panel/citas/{$cita['id']}/estado") ?>" data-campos="estado=<?= $estado ?>"><?= $nombre ?></button><?php endforeach ?></div></div>
