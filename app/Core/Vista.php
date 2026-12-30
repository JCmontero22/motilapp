<?php
declare(strict_types=1);

namespace App\Core;

final class Vista
{
    public static function crear(string $__nombre, array $__datos = []): string
    {
        extract($__datos, EXTR_SKIP);
        ob_start();
        try {
            require RAIZ . "/app/Views/$__nombre.php";
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
