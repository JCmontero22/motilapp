<?php
declare(strict_types=1);

use App\Core\Config;

define('RAIZ', dirname(__DIR__));

// Carga automática: App\Models\Cita está en app/Models/Cita.php
spl_autoload_register(function (string $clase): void {
    if (str_starts_with($clase, 'App\\')) {
        $archivo = RAIZ . '/app/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($archivo)) {
            require $archivo;
        }
    }
});

$archivo = getenv('MOTILAPP_CONFIG') ?: RAIZ . '/config/config.php';
if (is_file($archivo)) {
    Config::cargar(require $archivo);
} elseif (PHP_SAPI === 'cli') {
    exit("Falta config/config.php. Abre install.php en el navegador para crearlo.\n");
} elseif (!defined('INSTALANDO')) {
    header('Location: ' . App\Services\Instalador::base() . '/install.php');
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', Config::get('mostrar_errores') ? '1' : '0');
ini_set('log_errors', '1');
mb_internal_encoding('UTF-8');
date_default_timezone_set('America/Bogota');
require RAIZ . '/app/ayudas.php';
