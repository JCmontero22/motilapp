<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseDatos;
use App\Core\Controlador;
use App\Core\ErrorUsuario;
use App\Core\Validar;
use App\Core\Vista;
use App\Models\Ajuste;
use App\Models\Barberia;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\Servicio;
use App\Services\Reloj;
use App\Services\Suscripcion;

/** Panel de la barbería. Todo se busca con el id de la barbería que tiene la sesión abierta. */
final class PanelController extends Controlador
{
    /** Pone la vista dentro del panel, con sus pestañas y el estado de la suscripción. */
    private function pestana(string $tab, array $b, array $datos = [], array $js = []): void
    {
        $id = (int) $b['id'];
        $datos += ['barberia' => $b, 'tab' => $tab, 'sus' => new Suscripcion($b), 'ajustes' => Ajuste::todos()];
        $this->vista('panel/marco', $datos + [
            'titulo' => "Panel de {$b['nombre']}", 'privada' => true, 'js' => ['panel', ...$js],
            'faltaServicio' => !Servicio::lista($id, true), 'faltaBarbero' => !Barbero::lista($id, true),
            'cuerpo' => Vista::crear("panel/$tab", $datos),
        ]);
    }

    public function agenda(): void
    {
        $b = $this->miBarberia();
        $id = (int) $b['id'];
        $ahora = Reloj::en($b['zona_horaria']);
        $fecha = Validar::esFecha($this->campo('fecha')) ? $this->campo('fecha') : $ahora['fecha'];
        $barberos = Barbero::lista($id);
        foreach ($barberos as &$r) {
            $r['horario'] = $r['horario_propio'] ? Barberia::horario($id, (int) $r['id']) : null;
            $r['libre'] = in_array($fecha, Barberia::diasCerrados($id, (int) $r['id']), true);
        }
        unset($r);
        $this->pestana('agenda', $b, [
            'fecha' => $fecha, 'ahora' => $ahora, 'citas' => Cita::delDia($id, $fecha), 'barberos' => $barberos,
            'dia' => in_array($fecha, Barberia::diasCerrados($id), true) ? null : (Barberia::horario($id)[dia_semana($fecha)] ?? null),
        ]);
    }

    public function cita(string $id): void
    {
        $this->parte('panel/cita', ['cita' => Cita::deBarberia((int) $id, (int) $this->miBarberia()['id'])]);
    }

    public function estadoCita(string $id): void
    {
        $b = $this->miBarberia();
        $estado = $this->campo('estado');
        if (!is_string($estado) || !isset(Cita::NOMBRES[$estado])) {
            throw new ErrorUsuario('Ese estado no existe.');
        }
        BaseDatos::transaccion(function () use ($id, $b, $estado) {
            Barberia::bloquear((int) $b['id']);
            $cita = Cita::deBarberia((int) $id, (int) $b['id']);
            if ($cita['estado'] === Cita::CANCELADA && $estado !== Cita::CANCELADA && Cita::seCruza($cita)) {
                throw new ErrorUsuario('No se puede recuperar: esa hora ya la tiene otra cita.');
            }
            Cita::actualizar((int) $id, ['estado' => $estado]);
        });
        $this->json(['aviso' => 'Cita actualizada.']);
    }

    public function servicios(): void
    {
        $b = $this->miBarberia();
        $this->pestana('servicios', $b, ['servicios' => Servicio::lista((int) $b['id'])]);
    }

    public function servicio(?string $id = null): void
    {
        $b = $this->miBarberia();
        $this->parte('panel/servicio', ['servicio' => $id ? Servicio::deBarberia((int) $id, (int) $b['id'])
            : ['id' => 0, 'nombre' => '', 'descripcion' => '', 'precio' => null, 'duracion' => 30, 'activo' => 1]]);
    }

    public function guardarServicio(?string $id = null): void
    {
        $b = $this->miBarberia();
        $datos = [
            'nombre' => Validar::texto($this->campo('nombre'), 'el nombre del servicio', 60),
            'descripcion' => Validar::texto($this->campo('descripcion'), 'la descripción', 140, false),
            'precio' => Validar::pesos($this->campo('precio')),
            'duracion' => Validar::entero($this->campo('duracion'), 5, 480, 'La duración debe estar entre 5 minutos y 8 horas.'),
            'activo' => (int) (bool) $this->campo('activo'),
        ];
        if ($id) {
            Servicio::deBarberia((int) $id, (int) $b['id']);
            Servicio::actualizar((int) $id, $datos);
        } else {
            Servicio::crear($datos + ['barberia_id' => $b['id']]);
        }
        $this->json(['aviso' => 'Servicio guardado.']);
    }

    public function eliminarServicio(string $id): void
    {
        Servicio::deBarberia((int) $id, (int) $this->miBarberia()['id']);
        Servicio::eliminar((int) $id);
        $this->json(['aviso' => 'Servicio eliminado.']);
    }

    public function barberos(): void
    {
        $b = $this->miBarberia();
        $this->pestana('barberos', $b, ['barberos' => Barbero::lista((int) $b['id']), 'totalServicios' => count(Servicio::lista((int) $b['id']))]);
    }

    public function barbero(?string $id = null): void
    {
        $b = $this->miBarberia();
        $bid = (int) $b['id'];
        $barbero = $id ? Barbero::deBarberia((int) $id, $bid) : ['id' => 0, 'nombre' => '', 'especialidad' => '', 'activo' => 1, 'todos_servicios' => 1, 'horario_propio' => 0];
        $this->parte('panel/barbero', [
            'barbero' => $barbero, 'servicios' => Servicio::lista($bid), 'suyos' => $id ? Barbero::servicios((int) $id) : [],
            'horario' => Barberia::horario($bid, $barbero['horario_propio'] ? (int) $id : null),
            'libres' => $id ? Barberia::diasCerrados($bid, (int) $id) : [], 'hoy' => Reloj::en($b['zona_horaria'])['fecha'],
        ]);
    }

    public function guardarBarbero(?string $id = null): void
    {
        $b = $this->miBarberia();
        $bid = (int) $b['id'];
        $todos = array_map('intval', array_column(Servicio::lista($bid), 'id'));
        // Solo cuentan los servicios que de verdad son de esta barbería.
        $marcados = array_values(array_intersect($todos, array_map('intval', array_filter((array) $this->campo('servicios'), 'is_scalar'))));
        if ($todos && !$marcados) {
            throw new ErrorUsuario('Marca al menos un servicio.');
        }
        $hace = count($marcados) === count($todos);
        $propio = (bool) $this->campo('horario_propio');
        $horario = $propio ? Validar::horario($this->campo('horario')) : [];
        $libres = Validar::fechas($this->campo('dias'));
        $datos = [
            'nombre' => Validar::texto($this->campo('nombre'), 'el nombre del barbero', 60),
            'especialidad' => Validar::texto($this->campo('especialidad'), 'la especialidad', 100, false),
            'activo' => (int) (bool) $this->campo('activo'), 'todos_servicios' => (int) $hace, 'horario_propio' => (int) $propio,
        ];
        BaseDatos::transaccion(function () use ($id, $bid, $datos, $hace, $marcados, $horario, $libres) {
            if ($id) {
                Barbero::deBarberia((int) $id, $bid);
                Barbero::actualizar((int) $id, $datos);
            }
            $nid = $id ? (int) $id : Barbero::crear($datos + ['barberia_id' => $bid]);
            Barbero::guardarServicios($nid, $hace ? [] : $marcados);
            Barberia::guardarHorario($bid, $nid, $horario);
            Barberia::guardarDiasCerrados($bid, $nid, $libres);
        });
        $this->json(['aviso' => 'Barbero guardado.']);
    }

    public function eliminarBarbero(string $id): void
    {
        $b = $this->miBarberia();
        BaseDatos::transaccion(function () use ($id, $b) {
            Barberia::bloquear((int) $b['id']);
            Barbero::deBarberia((int) $id, (int) $b['id']);
            if ($n = Cita::proximas((int) $id, Reloj::en($b['zona_horaria']))) {
                throw new ErrorUsuario(($n === 1 ? 'Tiene 1 cita pendiente' : "Tiene $n citas pendientes") . '. Cancélalas primero o márcalo como inactivo.');
            }
            Barbero::eliminar((int) $id);
        });
        $this->json(['aviso' => 'Barbero eliminado.']);
    }

    public function horario(): void
    {
        $b = $this->miBarberia();
        $this->pestana('horario', $b, ['horario' => Barberia::horario((int) $b['id']), 'cerrados' => Barberia::diasCerrados((int) $b['id']), 'hoy' => Reloj::en($b['zona_horaria'])['fecha']]);
    }

    public function guardarHorario(): void
    {
        $id = (int) $this->miBarberia()['id'];
        $horario = Validar::horario($this->campo('horario'));
        $dias = Validar::fechas($this->campo('dias'));
        BaseDatos::transaccion(function () use ($id, $horario, $dias) {
            Barberia::guardarHorario($id, null, $horario);
            Barberia::guardarDiasCerrados($id, null, $dias);
        });
        $this->json(['aviso' => 'Horario guardado.']);
    }

    public function datos(): void
    {
        $this->pestana('datos', $this->miBarberia());
    }

    public function guardarDatos(): void
    {
        $id = (int) $this->miBarberia()['id'];
        $zona = $this->campo('zona_horaria');
        $color = $this->campo('color');
        Barberia::actualizar($id, [
            'nombre' => Validar::texto($this->campo('nombre'), 'el nombre de la barbería', 60),
            'ciudad' => Validar::texto($this->campo('ciudad'), 'la ciudad o zona', 60),
            'direccion' => Validar::texto($this->campo('direccion'), 'la dirección', 120, false),
            'telefono' => Validar::telefono($this->campo('telefono'), false),
            'descripcion' => Validar::texto($this->campo('descripcion'), 'la descripción', 240, false),
            'zona_horaria' => in_array($zona, timezone_identifiers_list(), true) ? $zona : throw new ErrorUsuario('Elige una zona horaria.'),
            'color' => in_array($color, Barberia::COLORES, true) ? $color : Barberia::COLORES[0],
            'slug' => Barberia::validarSlug($this->campo('slug'), $id),
        ]);
        $this->json(['aviso' => 'Datos guardados.']);
    }

    /** Recibe el logo ya reducido por el navegador; vacío lo quita. */
    public function guardarLogo(): void
    {
        $b = $this->miBarberia();
        $logo = $this->campo('logo');
        $nombre = '';
        if ($logo !== '') {
            $imagen = is_string($logo) && strlen($logo) <= 90000 && str_starts_with($logo, 'data:image/jpeg;base64,') ? base64_decode(substr($logo, 23), true) : false;
            $info = $imagen ? @getimagesizefromstring($imagen) : false;
            if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 512 || $info[1] > 512) {
                throw new ErrorUsuario('No pudimos usar esa imagen. Prueba con un archivo JPG o PNG.');
            }
            $nombre = $b['id'] . '-' . bin2hex(random_bytes(6)) . '.jpg';
            if (@file_put_contents(RAIZ . "/public/logos/$nombre", $imagen) === false) {
                throw new \RuntimeException('No se puede escribir en public/logos.');
            }
        }
        Barberia::actualizar((int) $b['id'], ['logo' => $nombre]);
        if ($b['logo']) {
            @unlink(RAIZ . '/public/logos/' . basename($b['logo']));
        }
        $this->json(['aviso' => $nombre ? 'Logo guardado.' : 'Logo quitado.']);
    }

    public function plan(): void
    {
        $b = $this->miBarberia();
        $this->pestana('plan', $b, ['pagos' => Pago::lista((int) $b['id'])]);
    }

    public function compartir(): void
    {
        $this->parte('panel/compartir', ['barberia' => $this->miBarberia()]);
    }
}
