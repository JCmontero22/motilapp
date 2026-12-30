<?php
$valor = fn (string $campo, string $defecto = '') => e(is_string($_POST[$campo] ?? null) ? $_POST[$campo] : $defecto);
$dominio = preg_replace('/^www\.|:\d+$/', '', $_SERVER['HTTP_HOST']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Instalar Motilapp</title>
<link rel="stylesheet" href="<?= e($sitio) ?>/assets/css/estilos.css">
</head>
<body><main><div class="wrap sec"><div class="narrow stackv">
<h1>Instalar Motilapp</h1>
<?php if ($error): ?><p class="note bad" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($paso === 'requisitos'): ?>
<p>Antes de instalar, corrige esto y recarga la página:</p><ul><?php foreach ($faltan as $f): ?><li><?= e($f) ?></li><?php endforeach ?></ul>
<?php elseif ($paso === 'instalada'): ?>
<p class="note">Motilapp ya está instalada. No se cambió nada.</p><a class="btn" href="<?= e($sitio) ?>/entrar">Entrar</a>
<?php elseif ($paso === 'lista'): ?>
<p class="note"><b>Las tablas quedaron creadas.</b></p>
<?php if ($texto): ?><p>El hosting no dejó guardar la configuración. Crea el archivo <b>config/config.php</b> con este contenido y listo:</p><textarea readonly aria-label="Contenido de config.php" style="min-height:300px;font-family:monospace;font-size:14px"><?= e($texto) ?></textarea>
<?php elseif ($adminIncompleto): ?><p>Falta tu cuenta de administrador: escribe en <b>config/config.php</b> tu correo y una clave de 12 caracteres o más.</p><?php endif ?>
<p>Entra con tu cuenta de administrador y, en "Precio y pago", escribe el valor de la mensualidad y cómo te pagan.</p><a class="btn" href="<?= e($sitio) ?>/entrar">Entrar</a>
<?php elseif ($paso === 'tablas'): ?>
<?php if ($error): ?><p>Corrige <b>config/config.php</b> y vuelve a cargar esta página.</p><a class="btn" href="<?= e($sitio) ?>/install.php">Volver a revisar</a>
<?php else: ?><p>Encontramos tu archivo <b>config/config.php</b>. Falta crear las tablas en esa base de datos.</p>
<?php if ($adminIncompleto): ?><p class="note">Recuerda escribir también tu correo de administrador y una clave de 12 caracteres o más.</p><?php endif ?>
<form method="post"><button class="btn" style="width:100%">Crear las tablas</button></form>
<?php endif ?>
<?php else: ?>
<p>Primero crea la base de datos vacía y su usuario desde el panel de tu hosting. Aquí se crean las tablas y la configuración.</p>
<form method="post" class="stackv" autocomplete="off"><h2>Base de datos</h2>
<label class="f">Servidor<input name="host" value="<?= $valor('host', 'localhost') ?>" required></label>
<label class="f">Nombre de la base de datos<input name="nombre" value="<?= $valor('nombre') ?>" required></label>
<label class="f">Usuario<input name="usuario" value="<?= $valor('usuario') ?>" required></label>
<label class="f">Clave<input name="clave" type="password" autocomplete="new-password"></label>
<h2>Tu cuenta de administrador</h2>
<label class="f">Correo<input name="admin_correo" type="email" value="<?= $valor('admin_correo') ?>" required></label>
<label class="f">Clave<input name="admin_clave" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><small>Mínimo 12 caracteres.</small></label>
<h2>Tu página</h2>
<label class="f">Dirección<input name="url" type="url" value="<?= $valor('url', $direccion) ?>" required></label>
<label class="f">Correo que envía los avisos (opcional)<input name="correo_desde" type="email" value="<?= $valor('correo_desde', filter_var("no-responder@$dominio", FILTER_VALIDATE_EMAIL) ?: '') ?>"><small>Créalo en tu hosting. Se usa para recuperar la contraseña y confirmar pagos.</small></label>
<button class="btn">Instalar</button></form>
<?php endif ?>
</div></div></main></body>
</html>
