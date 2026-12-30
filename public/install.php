<?php
/**
 * Instalador: crea las tablas en la base de datos configurada y, si falta, el archivo config/config.php.
 * Si Motilapp ya está instalada no hace nada, así que puedes dejar este archivo o borrarlo.
 */
if (PHP_VERSION_ID < 80100) {
    exit('Motilapp necesita PHP 8.1 o superior. Tu hosting tiene ' . PHP_VERSION . '. Cámbialo en "Seleccionar versión de PHP".');
}
define('INSTALANDO', true);
require dirname(__DIR__) . '/app/arranque.php';

use App\Core\Config;
use App\Core\ErrorUsuario;
use App\Core\Vista;
use App\Services\Instalador;

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$conConfig = (bool) Config::get('db');
$paso = $conConfig ? 'tablas' : 'formulario';
$error = $texto = '';
$faltan = Instalador::requisitos();
$enviado = $_SERVER['REQUEST_METHOD'] === 'POST';
try {
    if ($faltan) {
        $paso = 'requisitos';
    } elseif ($conConfig && Instalador::instalada()) {
        $paso = 'instalada';
    } elseif ($enviado) {
        if ($conConfig) {
            Instalador::crearTablas();
        } else {
            $texto = Instalador::configurar($_POST);
        }
        $paso = 'lista';
    }
} catch (ErrorUsuario $e) {
    $error = $e->getMessage();
}
$admin = Config::get('admin', []);
echo Vista::crear('instalar', [
    'paso' => $paso, 'error' => $error, 'texto' => $texto, 'faltan' => $faltan, 'sitio' => Instalador::base(), 'direccion' => Instalador::direccion(),
    'adminIncompleto' => empty($admin['correo']) || mb_strlen((string) ($admin['clave'] ?? '')) < 12,
]);
