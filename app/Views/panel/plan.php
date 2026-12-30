<?php
use App\Services\Suscripcion;

$mensaje = implode("\n", array_filter([
    'Hola, te envío el comprobante de pago de mi mensualidad.', ' ', "Negocio: {$barberia['nombre']}", "Ciudad o zona: {$barberia['ciudad']}",
    $barberia['telefono'] ? "Teléfono: {$barberia['telefono']}" : '', 'Valor: ' . dinero($ajustes['precio']),
    ($sus->faltan < 0 ? 'Venció' : 'Vence') . ': ' . fecha_larga($sus->hasta),
]));
?>
<div class="narrow stackv" style="margin:0"><h2>Tu plan</h2><div class="when"><span><?= e($sus->resumen()) ?></span><b><?= dinero($ajustes['precio']) ?> al mes</b><span class="mute">Todo incluido, sin límite de barberos ni de citas</span></div>
<div><h3>Cómo pagar</h3><p style="margin-top:6px;white-space:pre-line"><?= e($ajustes['como_pagar'] ?: 'Escríbenos para coordinar el pago.') ?></p>
<?php if (numero_whatsapp($ajustes['whatsapp'])): ?><a class="btn" style="margin-top:14px" id="proof" target="_blank" rel="noopener" href="<?= e(enlace_whatsapp($ajustes['whatsapp'], $mensaje)) ?>">Enviar comprobante</a><p class="mute" style="margin-top:8px">Se abre WhatsApp con el mensaje listo. Solo adjunta la foto o captura del pago.</p><?php endif ?>
<p class="mute" style="margin-top:10px">Activamos tu mes cuando confirmamos el pago. Tienes <?= Suscripcion::DIAS_PLAZO ?> días de plazo después del vencimiento.</p></div>
<div><h3>Tus pagos</h3><?= $pagos ? parte('pagos', ['pagos' => $pagos]) : '<p class="mute" style="margin-top:6px">Todavía no hay pagos registrados.</p>' ?></div></div>
