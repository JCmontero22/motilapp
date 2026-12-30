# Motilapp

Reserva de citas para barberías. PHP 8.1 o superior, MySQL 5.7/8 o MariaDB, jQuery. Sin frameworks ni Composer.

## Subirla a un hosting con cPanel

1. **Base de datos.** En "Bases de datos MySQL" crea una base vacía y un usuario con clave, y dale al usuario todos los privilegios sobre esa base. También puede ser una base que ya use otro sistema: todas las tablas terminan en `_motilapp` y no se cruzan con las demás.
2. **Archivos.** En el Administrador de archivos sube el .zip a tu carpeta de inicio (al lado de `public_html`, no adentro) y extráelo.
3. **Dominio.** En "Dominios", haz que tu dominio apunte a la carpeta `public` del proyecto.
   Si tu hosting no deja cambiar esa carpeta, copia todo el contenido del proyecto dentro de `public_html`, incluidos los archivos `.htaccess`. También funciona, y el código queda protegido.
4. **PHP y SSL.** En "Seleccionar versión de PHP" elige 8.1 o superior, con `pdo_mysql` y `mbstring` activos. Activa el certificado gratuito (AutoSSL o Let's Encrypt).
5. **Instalar.** Abre `https://tudominio.com/install.php`, escribe los datos de la base y tu cuenta de administrador, y toca "Instalar". Crea `config/config.php` y todas las tablas.
   Si ya escribiste `config/config.php` a mano (a partir de `config/config.example.php`), el instalador lo usa y solo crea las tablas.
6. **Primera entrada.** Entra en `/entrar` con tu cuenta de administrador, toca "Precio y pago" y escribe el valor de la mensualidad, cómo te pagan y tu WhatsApp.

Instala apenas subas los archivos: hasta entonces, cualquiera que abra la página ve el instalador. Después ya no hace nada, así que puedes dejarlo o borrarlo.

El servidor debe poder escribir en `almacen/sesiones` y `public/logos`. En cPanel normalmente ya puede; si no, dales permiso 755.

**Correos.** Crea en el hosting la cuenta que pusiste en `correo_desde`. Se usa para recuperar la contraseña y confirmar pagos. Para avisar además a las barberías antes de vencer, al vencer y al pausarse, crea una tarea en "Trabajos de cron", una vez al día:

    php /home/TU_USUARIO/motilapp/bin/avisos.php

**Copias de seguridad.** Programa en el hosting una copia diaria de la base de datos y de `public/logos`.

## Probarla en tu computador

Con XAMPP o Laragon: copia la carpeta en `htdocs/motilapp`, crea una base vacía y abre `http://localhost/motilapp/install.php`. Mientras pruebas, pon `'mostrar_errores' => true` en `config.php`. Para cargar barberías inventadas: `php bin/ejemplo.php`.

## Cómo está organizada

| Carpeta | Contenido |
|---|---|
| `public/` | Lo único visible desde internet: `index.php` (entrada única), CSS, jQuery y logos |
| `config/rutas.php` | Qué controlador atiende cada dirección |
| `app/Controllers/` | Controladores: sitio, citas, cuentas, panel y administrador |
| `app/Models/` | Modelos: barberías, usuarios, servicios, barberos, citas, pagos |
| `app/Views/` | Vistas en HTML y PHP |
| `app/Services/` | Reglas del negocio: `Agenda` (horas libres y reservas), `Suscripcion`, avisos, calendario |
| `app/Core/` | Base: conexión, enrutador, sesión, validación y clases de las que heredan modelos y controladores |
| `database/` | Tablas de la base de datos |
| `pruebas/` | Pruebas de las reglas |

**Dos reservas a la misma hora.** `Agenda::reservar` abre una transacción y bloquea la fila de la barbería (`SELECT ... FOR UPDATE`). Si dos personas confirman a la vez, la segunda espera, vuelve a revisar y recibe "Esa hora se acaba de ocupar".

**Pruebas.** Usa una base aparte que termine en `_pruebas` y ejecuta `php pruebas/pruebas.php`.
