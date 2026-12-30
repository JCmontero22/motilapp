<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Barberia;

/** Mensajes a las barberías sobre su mensualidad: por WhatsApp (los envía el administrador) y por correo. */
final class Avisos
{
    public static function texto(array $b, ?array $pago = null): string
    {
        $s = new Suscripcion($b);
        $hasta = fecha_larga($s->hasta);
        if ($pago) {
            return "Hola, {$b['nombre']}. Recibimos tu pago de " . dinero($pago['valor']) . '. Tu suscripción '
                . ($s->faltan < 0 ? 'quedó pagada' : 'está activa') . " hasta el $hasta. ¡Gracias!";
        }
        $a = Ajuste::todos();
        $estado = match ($s->estado) {
            Suscripcion::ACTIVA => "Tu suscripción está activa hasta el $hasta.",
            Suscripcion::PRUEBA => "Tu prueba gratis termina el $hasta.",
            Suscripcion::PLAZO => "Tu suscripción venció el $hasta. Para seguir recibiendo citas, paga antes del " . fecha_larga($s->sePausa) . '.',
            Suscripcion::PAUSADA => 'Tu página está pausada y no recibe citas nuevas. Al pagar se reactiva, con tu agenda y tus datos.',
        };
        return trim("Hola, {$b['nombre']}. $estado La mensualidad es de " . dinero($a['precio']) . ". {$a['como_pagar']}");
    }

    public static function pagoRecibido(array $b, ?string $correo, array $pago): void
    {
        if ($correo) {
            Correo::enviar($correo, 'Recibimos tu pago', self::texto($b, $pago) . "\n");
        }
    }

    /** Se ejecuta una vez al día. Escribe 3 días antes de vencer, al día siguiente de vencer y al pausarse. */
    public static function diarios(): int
    {
        $asuntos = [3 => 'Tu plan de Motilapp vence en 3 días', -1 => 'Tu plan de Motilapp venció', -Suscripcion::DIAS_PLAZO - 1 => 'Tu página en Motilapp está pausada'];
        $enviados = 0;
        foreach (Barberia::paraAdmin() as $b) {
            $asunto = $asuntos[(new Suscripcion($b))->faltan] ?? null;
            if ($asunto && $b['correo']) {
                $enviados += (int) Correo::enviar($b['correo'], $asunto, self::texto($b) . "\n\nMira cómo pagar: " . url('/panel/plan') . "\n");
            }
        }
        return $enviados;
    }
}
