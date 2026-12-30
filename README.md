# Motilapp

Reserva de citas para barberías. PHP 8.1 o superior, MySQL 5.7/8 o MariaDB, jQuery. Sin frameworks ni Composer.

## Subirla a un hosting con cPanel

1. **Base de datos.** En "Bases de datos MySQL" crea una base, un usuario con clave, y dale al usuario todos los privilegios sobre esa base. En phpMyAdmin, entra a la base, "Importar", y elige `database/esquema.sql`.
2. **Archivos.** En el Administrador de archivos sube el .zip a tu carpeta de inicio (al lado de `public_html`, no adentro) y extráelo. Queda la carpeta `motilapp`.
3. **Dominio.** En "Dominios", haz que `motilapp.com` apunte a la carpeta `motilapp/public`.
   Si tu hosting no deja cambiar esa carpeta, copia todo el contenido de `motilapp` dentro de `public_html`, incluidos los archivos `.htaccess`. También funciona, y el código queda protegido.
4. **Versión de PHP.** En "Seleccionar versión de PHP" elige 8.1 o superior, con `pdo_mysql` y `mbstring` activos.
5. **Configuración.** Copia `config/config.example.php` como `config/config.php` y escribe la dirección de tu página, los datos de la base, y el correo y la clave de tu cuenta de administrador (mínimo 12 caracteres).
6. **SSL.** Activa el certificado gratuito del hosting (AutoSSL o Let's Encrypt) y deja la dirección con `https://`.
7. **Primera entrada.** Entra en `/entrar` con tu cuenta de administrador, toca "Precio y pago" y escribe el valor de la mensualidad, cómo te pagan y tu WhatsApp.

El servidor debe poder escribir en `almacen/sesiones` y `public/logos`. En cPanel normalmente ya puede; si no, dales permiso 755.

**Correos.** Crea en el hosting la cuenta que pusiste en `correo_desde`. Se usa para recuperar la contraseña y confirmar pagos. Para avisar además a las barberías antes de vencer, al vencer y al pausarse, crea una tarea en "Trabajos de cron", una vez al día:

    php /home/TU_USUARIO/motilapp/bin/avisos.php

**Copias de seguridad.** Programa en el hosting una copia diaria de la base de datos y de `public/logos`.

## Probarla en tu computador

Con XAMPP o Laragon: copia la carpeta en `htdocs/motilapp`, crea la base e importa el esquema, y en `config.php` pon `'url' => 'http://localhost/motilapp'` y `'mostrar_errores' => true`. Para cargar barberías inventadas: `php bin/ejemplo.php`.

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
