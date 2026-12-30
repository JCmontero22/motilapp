<?php
declare(strict_types=1);

namespace App\Services;

/** Estado de la mensualidad de una barbería. */
final class Suscripcion
{
    public const DIAS_PRUEBA = 15;
    public const DIAS_PLAZO = 5;
    /** Una sola zona para todas: cambiar la de la barbería no mueve el vencimiento. */
    public const ZONA = 'America/Bogota';

    public const ACTIVA = 'activa';
    public const PRUEBA = 'prueba';
    public const PLAZO = 'plazo';
    public const PAUSADA = 'pausada';
    public const NOMBRES = [self::ACTIVA => 'Al día', self::PRUEBA => 'En prueba', self::PLAZO => 'Por pagar', self::PAUSADA => 'Pausada'];

    public readonly string $estado;
    public readonly string $hasta;
    public readonly string $sePausa;
    public readonly int $faltan;

    public function __construct(array $barberia)
    {
        $this->hasta = $barberia['pagado_hasta'];
        // El día del vencimiento todavía cuenta como pagado.
        $this->faltan = (int) round((strtotime("$this->hasta 12:00") - strtotime(self::hoy() . ' 12:00')) / 86400);
        $this->sePausa = sumar_dias($this->hasta, self::DIAS_PLAZO + 1);
        $this->estado = match (true) {
            $this->faltan >= 0 => $barberia['ha_pagado'] ? self::ACTIVA : self::PRUEBA,
            $this->faltan >= -self::DIAS_PLAZO => self::PLAZO,
            default => self::PAUSADA,
        };
    }

    public static function hoy(): string
    {
        return Reloj::en(self::ZONA)['fecha'];
    }

    public static function sumarMeses(string $fecha, int $n): string
    {
        [$a, $m, $d] = array_map('intval', explode('-', $fecha));
        $primero = mktime(12, 0, 0, $m + $n, 1, $a);
        return date('Y-m-', $primero) . sprintf('%02d', min($d, (int) date('t', $primero)));
    }

    public function resumen(): string
    {
        return match ($this->estado) {
            self::ACTIVA => 'Al día hasta el ' . fecha_larga($this->hasta),
            self::PRUEBA => $this->faltan ? 'Prueba gratis: te ' . ($this->faltan === 1 ? 'queda 1 día' : "quedan $this->faltan días") : 'Tu prueba gratis termina hoy',
            self::PLAZO => 'Venció el ' . fecha_larga($this->hasta),
            self::PAUSADA => 'Pausada desde el ' . fecha_larga($this->sePausa),
        };
    }
}
