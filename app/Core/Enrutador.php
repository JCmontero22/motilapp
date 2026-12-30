<?php
declare(strict_types=1);

namespace App\Core;

final class Enrutador
{
    private array $rutas = [];

    /** En la ruta, {id} acepta números, {token} un código de cita y {slug} el enlace de una barbería. */
    public function agregar(string $metodo, string $ruta, array $accion): void
    {
        $patron = strtr($ruta, ['{id}' => '(\d{1,9})', '{token}' => '([a-f0-9]{32})', '{slug}' => '([a-z0-9-]{3,45})', '.' => '\.']);
        $this->rutas[] = [$metodo, "#^$patron$#", $accion];
    }

    public function despachar(string $metodo, string $ruta): void
    {
        foreach ($this->rutas as [$m, $patron, [$clase, $funcion]]) {
            if ($m === $metodo && preg_match($patron, $ruta, $partes)) {
                (new $clase())->$funcion(...array_slice($partes, 1));
                return;
            }
        }
        throw new ErrorUsuario('No encontramos esa página.', 404);
    }
}
