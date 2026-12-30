<?php
declare(strict_types=1);

namespace App\Core;

/** Error con un mensaje que se le puede mostrar a la persona. */
final class ErrorUsuario extends \Exception
{
    public function __construct(string $mensaje, public readonly int $estado = 400)
    {
        parent::__construct($mensaje);
    }
}
