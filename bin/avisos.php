<?php
// Tarea diaria (cron): php /home/USUARIO/motilapp/bin/avisos.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/arranque.php';
echo App\Services\Avisos::diarios() . " correos enviados.\n";
