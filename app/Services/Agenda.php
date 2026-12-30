<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Models\Barberia;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;

/** Decide qué horas están libres y hace las reservas. */
final class Agenda
{
    public const PASO = 15;      // cada cuántos minutos se ofrece una hora
    public const MAX_DIAS = 60;  // hasta cuántos días adelante se puede agendar
    private const MAX_PENDIENTES = 4;

    /** Horas libres de un servicio en una fecha. Sin barbero, junta las de todos. */
    public function horas(array $barberia, int $servicioId, ?int $barberoId, string $fecha): array
    {
        [, $opciones] = $this->opciones($barberia, $servicioId, $barberoId, $fecha);
        $horas = array_values(array_unique(array_merge(...array_column($opciones, 'horas'))));
        sort($horas);
        return $horas;
    }

    /** Reserva la cita y devuelve su código. */
    public function reservar(array $barberia, int $servicioId, ?int $barberoId, string $fecha, int $inicio, array $cliente): string
    {
        return BaseDatos::transaccion(function () use ($barberia, $servicioId, $barberoId, $fecha, $inicio, $cliente) {
            // Primero se bloquea la barbería: dos reservas a la vez se atienden una después de la otra,
            // y la segunda ya ve la hora ocupada. Debe ser la primera consulta de la transacción.
            $barberia = Barberia::bloquear((int) $barberia['id']);
            [$servicio, $opciones] = $this->opciones($barberia, $servicioId, $barberoId, $fecha);
            $libres = array_values(array_filter($opciones, fn ($o) => in_array($inicio, $o['horas'], true)));
            if (!$libres) {
                throw new ErrorUsuario('Esa hora se acaba de ocupar. Elige otra.', 409);
            }
            if (Cita::pendientesDeTelefono((int) $barberia['id'], $cliente['telefono'], Reloj::en($barberia['zona_horaria'])['fecha']) >= self::MAX_PENDIENTES) {
                throw new ErrorUsuario('Ese teléfono ya tiene 4 citas pendientes. Llama a la barbería para agendar más.');
            }
            // Si eligió "Cualquiera", la toma quien tenga menos citas ese día.
            usort($libres, fn ($a, $b) => $a['citas'] <=> $b['citas']);
            $barbero = $libres[0]['barbero'];
            $token = bin2hex(random_bytes(16));
            Cita::crear($cliente + [
                'token' => $token, 'barberia_id' => $barberia['id'], 'barbero_id' => $barbero['id'], 'servicio_id' => $servicio['id'],
                'fecha' => $fecha, 'inicio' => $inicio, 'duracion' => $servicio['duracion'], 'precio' => $servicio['precio'],
                'servicio' => $servicio['nombre'], 'barbero' => $barbero['nombre'],
            ]);
            return $token;
        });
    }

    /** @return array{0: array, 1: array} el servicio y, por cada barbero que lo hace, sus horas libres */
    private function opciones(array $barberia, int $servicioId, ?int $barberoId, string $fecha): array
    {
        if ((new Suscripcion($barberia))->estado === Suscripcion::PAUSADA) {
            throw new ErrorUsuario('Esta barbería no recibe citas en línea por ahora.');
        }
        $id = (int) $barberia['id'];
        $servicio = Servicio::buscar($servicioId);
        if (!$servicio || (int) $servicio['barberia_id'] !== $id || !$servicio['activo']) {
            throw new ErrorUsuario('Ese servicio ya no está disponible.');
        }
        $barberos = array_filter(Barbero::queHacen($id, $servicioId), fn ($b) => $barberoId === null || (int) $b['id'] === $barberoId);
        if (!$barberos) {
            throw new ErrorUsuario('Ese barbero no está disponible para este servicio.');
        }
        $ahora = Reloj::en($barberia['zona_horaria']);
        $citas = array_filter(Cita::delDia($id, $fecha), fn ($c) => $c['estado'] !== Cita::CANCELADA);
        $general = Barberia::horario($id);
        $cerrada = in_array($fecha, Barberia::diasCerrados($id), true);
        $opciones = [];
        foreach ($barberos as $b) {
            $suyas = array_filter($citas, fn ($c) => (int) $c['barbero_id'] === (int) $b['id']);
            $propio = $b['horario_propio'] ? Barberia::horario($id, (int) $b['id']) : $general;
            $libra = $cerrada || in_array($fecha, Barberia::diasCerrados($id, (int) $b['id']), true);
            $opciones[] = [
                'barbero' => $b, 'citas' => count($suyas),
                'horas' => $libra ? [] : self::libres($general, $propio, (int) $servicio['duracion'], $fecha, $suyas, $ahora),
            ];
        }
        return [$servicio, $opciones];
    }

    /** Horas en que cabe la cita completa, dentro del horario de la barbería y del barbero, sin cruzarse con otra. */
    public static function libres(array $general, array $propio, int $duracion, string $fecha, array $citas, array $ahora): array
    {
        $a = $general[dia_semana($fecha)] ?? null;
        $b = $propio[dia_semana($fecha)] ?? null;
        if (!$a || !$b || $fecha < $ahora['fecha'] || $fecha > sumar_dias($ahora['fecha'], self::MAX_DIAS)) {
            return [];
        }
        $cabe = fn ($h, $ini, $fin) => $ini >= $h['abre'] && $fin <= $h['cierra']
            && ($h['descanso_inicio'] === null || $fin <= $h['descanso_inicio'] || $ini >= $h['descanso_fin']);
        $horas = [];
        $desde = (int) ceil(max($a['abre'], $b['abre']) / self::PASO) * self::PASO;
        for ($t = $desde; $t + $duracion <= min($a['cierra'], $b['cierra']); $t += self::PASO) {
            $fin = $t + $duracion;
            if (($fecha === $ahora['fecha'] && $t <= $ahora['minuto']) || !$cabe($a, $t, $fin) || !$cabe($b, $t, $fin)) {
                continue;
            }
            foreach ($citas as $c) {
                if ($t < $c['inicio'] + $c['duracion'] && $fin > $c['inicio']) {
                    continue 2;
                }
            }
            $horas[] = $t;
        }
        return $horas;
    }
}
