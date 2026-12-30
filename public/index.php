<?php
declare(strict_types=1);

// Única entrada de la aplicación: toda visita llega aquí y el enrutador elige el controlador.
use App\Core\Config;
use App\Core\Enrutador;
use App\Core\ErrorUsuario;
use App\Core\Sesion;
use App\Core\Vista;
use App\Models\Usuario;
use App\Services\Instalador;

require dirname(__DIR__) . '/app/arranque.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

$metodo = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
try {
    Sesion::iniciar();
    if ($metodo !== 'GET') {
        Sesion::comprobarCsrf();
    }
    $ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $base = (string) parse_url(Config::get('url'), PHP_URL_PATH);
    if ($base !== '' && str_starts_with($ruta, $base)) {
        $ruta = substr($ruta, strlen($base));
    }
    $enrutador = new Enrutador();
    (require RAIZ . '/config/rutas.php')($enrutador);
    $enrutador->despachar($metodo, '/' . trim($ruta, '/'));
} catch (Throwable $e) {
    // Faltan tablas o son de otro sistema: el instalador explica qué hacer.
    if ($e instanceof PDOException && in_array($e->getCode(), ['42S02', '42S22'], true) && $metodo === 'GET') {
        header('Location: ' . Instalador::base() . '/install.php');
        exit;
    }
    [$estado, $mensaje] = match (true) {
        $e instanceof ErrorUsuario => [$e->estado, $e->getMessage()],
        // Dos personas guardaron el mismo enlace o correo a la vez.
        $e instanceof PDOException && $e->getCode() === '23000' => [409, 'Ese dato ya existe. Revisa e intenta de nuevo.'],
        default => [500, 'Algo falló de nuestro lado. Intenta de nuevo en un momento.'],
    };
    if ($estado === 500 || $e instanceof PDOException) {
        error_log((string) $e);
    }
    // El administrador ve la causa; los demás, solo un mensaje general.
    if ($estado === 500 && (Config::get('mostrar_errores') || Usuario::esAdmin())) {
        $mensaje = $e->getMessage();
    }
    http_response_code($estado);
    header('Cache-Control: no-store');
    if ($metodo !== 'GET' || es_ajax()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        // Solo se pregunta por el administrador: no usa la base de datos, así que esta página se ve aunque ella falle.
        echo Vista::crear('plantilla', ['titulo' => 'No pudimos abrir esta página', 'privada' => true, 'cuenta' => Usuario::esAdmin() ? 'admin' : '', 'contenido' => Vista::crear('error', ['mensaje' => $mensaje])]);
    }
}
