<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

final class Reloj
{
    /** Fecha y minuto actuales en una zona horaria. */
    public static function en(string $zona): array
    {
        $t = new DateTimeImmutable('now', new DateTimeZone($zona));
        return ['fecha' => $t->format('Y-m-d'), 'minuto' => (int) $t->format('G') * 60 + (int) $t->format('i')];
    }

    /** Hora local de la barbería en UTC, como la piden los calendarios. */
    public static function utc(string $fecha, int $minuto, string $zona): string
    {
        return (new DateTimeImmutable(sprintf('%s %02d:%02d', $fecha, intdiv($minuto, 60), $minuto % 60), new DateTimeZone($zona)))
            ->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }
}
