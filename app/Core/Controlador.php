<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Barberia;
use App\Models\Usuario;

abstract class Controlador
{
    /** Muestra una vista dentro de la plantilla general. */
    protected function vista(string $nombre, array $datos = [], ?string $plantilla = 'plantilla'): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $contenido = Vista::crear($nombre, $datos);
        echo $plantilla ? Vista::crear($plantilla, $datos + ['contenido' => $contenido]) : $contenido;
    }

    /** Muestra solo un pedazo, para las ventanas que abre jQuery. */
    protected function parte(string $nombre, array $datos = []): void
    {
        $this->vista($nombre, $datos, null);
    }

    protected function json(array $datos = []): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos + ['ok' => true], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    protected function redirigir(string $ruta): never
    {
        header('Location: ' . url($ruta));
        exit;
    }

    protected function campo(string $nombre): mixed
    {
        return $_POST[$nombre] ?? $_GET[$nombre] ?? null;
    }

    /** La barbería de la sesión. Si no hay, envía a entrar. */
    protected function miBarberia(): array
    {
        $usuario = Usuario::enSesion();
        $barberia = $usuario ? Barberia::buscar((int) $usuario['barberia_id']) : null;
        return $barberia ?? $this->pedirEntrada();
    }

    protected function soloAdmin(): void
    {
        if (!Usuario::esAdmin()) {
            $this->pedirEntrada();
        }
    }

    private function pedirEntrada(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || es_ajax()) {
            throw new ErrorUsuario('Tu sesión terminó. Entra de nuevo.', 401);
        }
        $this->redirigir('/entrar');
    }
}
