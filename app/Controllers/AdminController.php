<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controlador;
use App\Core\ErrorUsuario;
use App\Core\Validar;
use App\Models\Ajuste;
use App\Models\Barberia;
use App\Models\Pago;
use App\Services\Avisos;
use App\Services\Suscripcion;

/** Panel de quien administra Motilapp: barberías, mensualidades y pagos. */
final class AdminController extends Controlador
{
    public function inicio(): void
    {
        $this->soloAdmin();
        $barberias = array_map(fn ($b) => $b + ['sus' => new Suscripcion($b)], Barberia::paraAdmin());
        $this->vista('admin/inicio', [
            'titulo' => 'Administrar barberías', 'privada' => true, 'js' => ['listas'], 'barberias' => $barberias,
            'cuantas' => array_count_values(array_map(fn ($b) => $b['sus']->estado, $barberias)),
            'recibido' => Pago::recibidoEnMes(substr(Suscripcion::hoy(), 0, 7)),
        ]);
    }

    public function plan(): void
    {
        $this->soloAdmin();
        $this->parte('admin/plan', ['ajustes' => Ajuste::todos()]);
    }

    public function guardarPlan(): void
    {
        $this->soloAdmin();
        $whatsapp = Validar::telefono($this->campo('whatsapp'), false);
        if ($whatsapp !== '' && numero_whatsapp($whatsapp) === '') {
            throw new ErrorUsuario('Escribe un celular de 10 dígitos, o el número con + y el código del país.');
        }
        Ajuste::guardar([
            'precio' => Validar::pesos($this->campo('precio')),
            'como_pagar' => Validar::texto($this->campo('como_pagar'), 'cómo te pagan', 300, false),
            'whatsapp' => $whatsapp,
        ]);
        $this->json(['aviso' => 'Datos guardados.']);
    }

    public function barberia(string $id): void
    {
        $b = $this->buscar($id);
        $this->parte('admin/barberia', ['b' => $b, 'sus' => new Suscripcion($b), 'pagos' => Pago::lista((int) $id), 'ajustes' => Ajuste::todos()]);
    }

    public function aviso(string $id): void
    {
        $b = $this->buscar($id);
        $pago = $this->campo('pago') ? (Pago::lista((int) $id)[0] ?? null) : null;
        $this->parte('admin/aviso', ['b' => $b, 'pago' => $pago, 'texto' => Avisos::texto($b, $pago)]);
    }

    public function registrarPago(string $id): void
    {
        $b = $this->buscar($id);
        $meses = Validar::entero($this->campo('meses'), 1, 12, 'Elige cuántos meses pagó.');
        Pago::registrar((int) $id, $meses, Validar::pesos($this->campo('valor')), Validar::texto($this->campo('nota'), 'la nota', 120, false));
        Avisos::pagoRecibido(Barberia::buscar((int) $id), $b['correo'], Pago::lista((int) $id)[0]);
        $this->json(['ventana' => url("/admin/barberias/$id/aviso?pago=1")]);
    }

    public function anularPago(string $id): void
    {
        $this->buscar($id);
        Pago::anularUltimo((int) $id);
        $this->json(['aviso' => 'Pago anulado.']);
    }

    public function vencimiento(string $id): void
    {
        $b = $this->buscar($id);
        Barberia::actualizar((int) $b['id'], ['pagado_hasta' => Validar::fecha($this->campo('fecha'))]);
        $this->json(['aviso' => 'Vencimiento actualizado.']);
    }

    private function buscar(string $id): array
    {
        $this->soloAdmin();
        foreach (Barberia::paraAdmin() as $b) {
            if ((int) $b['id'] === (int) $id) {
                return $b;
            }
        }
        throw new ErrorUsuario('Esa barbería ya no existe.', 404);
    }
}
