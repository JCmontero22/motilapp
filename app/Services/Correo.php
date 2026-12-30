<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/** Envía correos sencillos con el servidor de correo del hosting. */
final class Correo
{
    public static function enviar(string $para, string $asunto, string $texto): bool
    {
        $desde = Config::get('correo_desde');
        $enviado = $desde && @mail($para, mb_encode_mimeheader($asunto, 'UTF-8'), $texto, [
            'From' => "Motilapp <$desde>", 'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=utf-8', 'Content-Transfer-Encoding' => '8bit',
        ]);
        if (!$enviado) {
            error_log("Motilapp: no se pudo enviar el correo \"$asunto\".");
        }
        return (bool) $enviado;
    }
}
