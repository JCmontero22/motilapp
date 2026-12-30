<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controlador;
use App\Models\Barberia;
use App\Models\Barbero;
use App\Models\Servicio;
use App\Services\Reloj;
use App\Services\Suscripcion;

/** Páginas públicas: inicio y página de cada barbería. */
final class SitioController extends Controlador
{
    public function inicio(): void
    {
        $this->vista('inicio', ['titulo' => 'Motilapp: reserva tu cita en la barbería', 'barberias' => Barberia::disponibles(), 'js' => ['listas']]);
    }

    public function barberia(string $slug): void
    {
        $b = Barberia::porSlug($slug);
        $id = (int) $b['id'];
        $servicios = Servicio::lista($id, true);
        $barberos = Barbero::lista($id, true);
        $conBarbero = array_filter($servicios, fn ($s) => array_filter($barberos, fn ($r) => $r['todos_servicios'] || in_array((int) $s['id'], $r['servicios'], true)));
        $this->vista('barberia', [
            'titulo' => "Reserva en {$b['nombre']}", 'descripcion' => $b['descripcion'] ?: 'Elige servicio, barbero y hora. Sin llamadas ni esperas.',
            'imagen' => $b['logo'] ? url("/logos/{$b['logo']}") : '', 'barberia' => $b, 'servicios' => $servicios, 'barberos' => $barberos,
            'horario' => Barberia::horario($id), 'cerrados' => Barberia::diasCerrados($id), 'hoy' => Reloj::en($b['zona_horaria'])['fecha'],
            'listo' => $conBarbero && (new Suscripcion($b))->estado !== Suscripcion::PAUSADA, 'js' => ['reservar'],
        ]);
    }
}
