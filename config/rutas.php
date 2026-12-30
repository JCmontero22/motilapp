<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\CitaController;
use App\Controllers\CuentaController;
use App\Controllers\PanelController;
use App\Controllers\SitioController;
use App\Core\Enrutador;

return function (Enrutador $r): void {
    $r->agregar('GET', '/', [SitioController::class, 'inicio']);

    $r->agregar('GET', '/registro', [CuentaController::class, 'registro']);
    $r->agregar('POST', '/registro', [CuentaController::class, 'registrar']);
    $r->agregar('GET', '/entrar', [CuentaController::class, 'entrar']);
    $r->agregar('POST', '/entrar', [CuentaController::class, 'iniciar']);
    $r->agregar('POST', '/salir', [CuentaController::class, 'salir']);
    $r->agregar('GET', '/olvide', [CuentaController::class, 'olvide']);
    $r->agregar('POST', '/olvide', [CuentaController::class, 'enviarEnlace']);
    $r->agregar('GET', '/restablecer', [CuentaController::class, 'restablecer']);
    $r->agregar('POST', '/restablecer', [CuentaController::class, 'guardarClave']);

    $r->agregar('GET', '/cita/{token}', [CitaController::class, 'ver']);
    $r->agregar('GET', '/cita/{token}.ics', [CitaController::class, 'calendario']);
    $r->agregar('POST', '/cita/{token}/cancelar', [CitaController::class, 'cancelar']);

    $r->agregar('GET', '/panel', [PanelController::class, 'agenda']);
    $r->agregar('GET', '/panel/citas/{id}', [PanelController::class, 'cita']);
    $r->agregar('POST', '/panel/citas/{id}/estado', [PanelController::class, 'estadoCita']);
    $r->agregar('GET', '/panel/servicios', [PanelController::class, 'servicios']);
    $r->agregar('GET', '/panel/servicios/nuevo', [PanelController::class, 'servicio']);
    $r->agregar('GET', '/panel/servicios/{id}', [PanelController::class, 'servicio']);
    $r->agregar('POST', '/panel/servicios/nuevo', [PanelController::class, 'guardarServicio']);
    $r->agregar('POST', '/panel/servicios/{id}', [PanelController::class, 'guardarServicio']);
    $r->agregar('POST', '/panel/servicios/{id}/eliminar', [PanelController::class, 'eliminarServicio']);
    $r->agregar('GET', '/panel/barberos', [PanelController::class, 'barberos']);
    $r->agregar('GET', '/panel/barberos/nuevo', [PanelController::class, 'barbero']);
    $r->agregar('GET', '/panel/barberos/{id}', [PanelController::class, 'barbero']);
    $r->agregar('POST', '/panel/barberos/nuevo', [PanelController::class, 'guardarBarbero']);
    $r->agregar('POST', '/panel/barberos/{id}', [PanelController::class, 'guardarBarbero']);
    $r->agregar('POST', '/panel/barberos/{id}/eliminar', [PanelController::class, 'eliminarBarbero']);
    $r->agregar('GET', '/panel/horario', [PanelController::class, 'horario']);
    $r->agregar('POST', '/panel/horario', [PanelController::class, 'guardarHorario']);
    $r->agregar('GET', '/panel/datos', [PanelController::class, 'datos']);
    $r->agregar('POST', '/panel/datos', [PanelController::class, 'guardarDatos']);
    $r->agregar('POST', '/panel/logo', [PanelController::class, 'guardarLogo']);
    $r->agregar('GET', '/panel/plan', [PanelController::class, 'plan']);
    $r->agregar('GET', '/panel/compartir', [PanelController::class, 'compartir']);

    $r->agregar('GET', '/admin', [AdminController::class, 'inicio']);
    $r->agregar('GET', '/admin/plan', [AdminController::class, 'plan']);
    $r->agregar('POST', '/admin/plan', [AdminController::class, 'guardarPlan']);
    $r->agregar('GET', '/admin/barberias/{id}', [AdminController::class, 'barberia']);
    $r->agregar('GET', '/admin/barberias/{id}/aviso', [AdminController::class, 'aviso']);
    $r->agregar('POST', '/admin/barberias/{id}/pago', [AdminController::class, 'registrarPago']);
    $r->agregar('POST', '/admin/barberias/{id}/anular', [AdminController::class, 'anularPago']);
    $r->agregar('POST', '/admin/barberias/{id}/vencimiento', [AdminController::class, 'vencimiento']);

    // Al final: el enlace propio de cada barbería, como motilapp.com/la-navaja
    $r->agregar('GET', '/{slug}', [SitioController::class, 'barberia']);
    $r->agregar('GET', '/{slug}/horas', [CitaController::class, 'horas']);
    $r->agregar('POST', '/{slug}/reservar', [CitaController::class, 'reservar']);
};
