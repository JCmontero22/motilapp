<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controlador;
use App\Core\ErrorUsuario;
use App\Core\Validar;
use App\Models\Barberia;
use App\Models\Cita;
use App\Services\Agenda;
use App\Services\Calendario;
use App\Services\Limite;

/** Lo que hace el cliente: ver horas libres, reservar, consultar y cancelar. */
final class CitaController extends Controlador
{
    public function horas(string $slug): void
    {
        [$servicio, $barbero, $fecha] = $this->eleccion();
        $grupos = ['Mañana' => [], 'Tarde' => [], 'Noche' => []];
        foreach ((new Agenda())->horas(Barberia::porSlug($slug), $servicio, $barbero, $fecha) as $t) {
            $grupos[$t < 720 ? 'Mañana' : ($t < 1080 ? 'Tarde' : 'Noche')][] = ['inicio' => $t, 'texto' => hora($t)];
        }
        $this->json(['grupos' => array_filter($grupos)]);
    }

    public function reservar(string $slug): void
    {
        [$servicio, $barbero, $fecha] = $this->eleccion();
        $inicio = Validar::entero($this->campo('inicio'), 0, 1439, 'Elige una hora.');
        $cliente = [
            'cliente' => Validar::texto($this->campo('cliente'), 'tu nombre', 60),
            'telefono' => Validar::telefono($this->campo('telefono')),
            'nota' => Validar::texto($this->campo('nota'), 'la nota', 200, false),
        ];
        Limite::contar('reservar');
        $token = (new Agenda())->reservar(Barberia::porSlug($slug), $servicio, $barbero, $fecha, $inicio, $cliente);
        $this->json(['ir' => url("/cita/$token")]);
    }

    public function ver(string $token): void
    {
        $cita = Cita::porToken($token);
        $barberia = Barberia::buscar((int) $cita['barberia_id']);
        $apple = preg_match('/iPhone|iPad|Macintosh/', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $this->vista('cita', [
            'titulo' => "Tu cita en {$barberia['nombre']}", 'privada' => true, 'cita' => $cita, 'barberia' => $barberia,
            'puedeCancelar' => Cita::puedeCancelar($cita, $barberia['zona_horaria']),
            'calendario' => $apple ? url("/cita/$token.ics") : Calendario::google($cita, $barberia),
        ]);
    }

    public function calendario(string $token): void
    {
        $cita = Cita::porToken($token);
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: inline; filename="cita.ics"');
        echo Calendario::ics($cita, Barberia::buscar((int) $cita['barberia_id']));
    }

    public function cancelar(string $token): void
    {
        Limite::contar('cancelar');
        $cita = Cita::porToken($token);
        if (!Cita::puedeCancelar($cita, Barberia::buscar((int) $cita['barberia_id'])['zona_horaria'])) {
            throw new ErrorUsuario('Esta cita ya no se puede cancelar.');
        }
        Cita::actualizar((int) $cita['id'], ['estado' => Cita::CANCELADA]);
        $this->json();
    }

    /** Servicio, barbero (vacío = cualquiera) y fecha. */
    private function eleccion(): array
    {
        $barbero = $this->campo('barbero');
        return [
            Validar::entero($this->campo('servicio'), 1, PHP_INT_MAX, 'Elige un servicio.'),
            $barbero === null || $barbero === '' ? null : Validar::entero($barbero, 1, PHP_INT_MAX, 'Elige un barbero.'),
            Validar::fecha($this->campo('fecha')),
        ];
    }
}
