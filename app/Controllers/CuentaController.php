<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseDatos;
use App\Core\Controlador;
use App\Core\ErrorUsuario;
use App\Core\Sesion;
use App\Core\Validar;
use App\Models\Barberia;
use App\Models\Recuperacion;
use App\Models\Usuario;
use App\Services\Correo;
use App\Services\Limite;
use App\Services\Suscripcion;

final class CuentaController extends Controlador
{
    public function registro(): void
    {
        $this->siYaEntro();
        $this->vista('cuenta/registro', ['titulo' => 'Registra tu barbería en Motilapp']);
    }

    public function registrar(): void
    {
        $nombre = Validar::texto($this->campo('nombre'), 'el nombre de la barbería', 60);
        $ciudad = Validar::texto($this->campo('ciudad'), 'la ciudad o zona', 60);
        $correo = Validar::correo($this->campo('correo'));
        $clave = Validar::clave($this->campo('clave'));
        Limite::contar('registro');
        if ($correo === Usuario::correoAdmin() || Usuario::porCorreo($correo)) {
            throw new ErrorUsuario('Ya existe una cuenta con ese correo.');
        }
        $zona = $this->campo('zona');
        $usuario = BaseDatos::transaccion(function () use ($nombre, $ciudad, $correo, $clave, $zona) {
            $hoy = Suscripcion::hoy();
            $id = Barberia::crear([
                'nombre' => $nombre, 'slug' => Barberia::slugLibre($nombre), 'ciudad' => $ciudad,
                'zona_horaria' => in_array($zona, timezone_identifiers_list(), true) ? $zona : Suscripcion::ZONA,
                'pagado_hasta' => sumar_dias($hoy, Suscripcion::DIAS_PRUEBA), 'creada_en' => $hoy,
            ]);
            // Horario inicial: lunes a sábado de 9 a. m. a 7 p. m.
            $dia = ['abre' => 540, 'cierra' => 1140, 'descanso_inicio' => null, 'descanso_fin' => null];
            Barberia::guardarHorario($id, null, array_fill(1, 6, $dia));
            return Usuario::buscar(Usuario::crear(['barberia_id' => $id, 'correo' => $correo, 'clave' => password_hash($clave, PASSWORD_BCRYPT)]));
        });
        Usuario::abrirSesion($usuario);
        $this->json(['ir' => url('/panel/servicios')]);
    }

    public function entrar(): void
    {
        $this->siYaEntro();
        $this->vista('cuenta/entrar', ['titulo' => 'Entra a tu barbería']);
    }

    public function iniciar(): void
    {
        Limite::contar('entrar');
        $correo = mb_strtolower(Validar::texto($this->campo('correo'), 'tu correo', 120));
        $clave = is_string($this->campo('clave')) ? $this->campo('clave') : '';
        if (Usuario::entrarComoAdmin($correo, $clave)) {
            $this->json(['ir' => url('/admin')]);
            return;
        }
        $usuario = Usuario::comprobar($correo, $clave) ?? throw new ErrorUsuario('El correo o la contraseña no coinciden.', 401);
        Usuario::abrirSesion($usuario);
        $this->json(['ir' => url('/panel')]);
    }

    public function salir(): void
    {
        Sesion::salir();
        $this->json(['ir' => url('/')]);
    }

    public function olvide(): void
    {
        $this->vista('cuenta/olvide', ['titulo' => 'Recupera tu contraseña']);
    }

    public function enviarEnlace(): void
    {
        $correo = Validar::correo($this->campo('correo'));
        Limite::contar('olvide');
        if ($usuario = Usuario::porCorreo($correo)) {
            $enlace = url('/restablecer?codigo=' . Recuperacion::crear((int) $usuario['id']));
            Correo::enviar($correo, 'Cambia tu contraseña de Motilapp', "Hola.\n\nAbre este enlace para crear una contraseña nueva. Funciona durante una hora:\n\n$enlace\n\nSi no lo pediste, ignora este correo.\n");
        }
        // La respuesta es la misma exista o no la cuenta, para no revelar quién está registrado.
        $this->json(['aviso' => 'Si ese correo tiene una cuenta, te enviamos un enlace para cambiar la contraseña. Revisa también el correo no deseado.']);
    }

    public function restablecer(): void
    {
        Recuperacion::usuario($this->campo('codigo')) ?? throw new ErrorUsuario('Ese enlace ya venció o ya se usó. Pide uno nuevo en "Olvidé mi contraseña".', 404);
        $this->vista('cuenta/restablecer', ['titulo' => 'Crea una contraseña nueva', 'privada' => true, 'codigo' => $this->campo('codigo')]);
    }

    public function guardarClave(): void
    {
        Limite::contar('restablecer');
        $clave = Validar::clave($this->campo('clave'));
        $usuario = Recuperacion::usuario($this->campo('codigo')) ?? throw new ErrorUsuario('Ese enlace ya venció o ya se usó. Pide uno nuevo.');
        $id = (int) $usuario['id'];
        Usuario::actualizar($id, ['clave' => password_hash($clave, PASSWORD_BCRYPT)]);
        Recuperacion::gastar($id);
        Usuario::abrirSesion(Usuario::buscar($id));
        $this->json(['ir' => url('/panel')]);
    }

    private function siYaEntro(): void
    {
        if (Usuario::esAdmin()) {
            $this->redirigir('/admin');
        }
        if (Usuario::enSesion()) {
            $this->redirigir('/panel');
        }
    }
}
