<?php
use App\Core\Sesion;
use App\Models\Usuario;

$cuenta ??= Usuario::esAdmin() ? 'admin' : (Usuario::enSesion() ? 'panel' : '');
$enPanel = isset($tab) || ($js ?? null) === ['listas'] && !empty($privada);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?></title>
<meta name="csrf" content="<?= e(Sesion::csrf()) ?>">
<?php if (!empty($privada)): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<meta name="description" content="<?= e($descripcion ?? 'Elige barbería, servicio, barbero y hora. Sin llamadas ni esperas.') ?>">
<meta property="og:title" content="<?= e($titulo) ?>">
<meta property="og:description" content="<?= e($descripcion ?? 'Elige barbería, servicio, barbero y hora. Sin llamadas ni esperas.') ?>">
<?php if (!empty($imagen)): ?><meta property="og:image" content="<?= e($imagen) ?>"><?php endif ?>
<?php endif ?>
<link rel="icon" href="<?= recurso('icono.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= recurso('css/estilos.css') ?>">
</head>
<body>
<header id="top"><div class="wrap bar">
<a class="logo" href="<?= url('/') ?>"><svg viewBox="0 0 26 26" aria-hidden="true"><rect width="26" height="26" rx="7" fill="currentColor"/><path d="M7 11l12-6v4.500l-12 6zM7 18.500l12-6V17l-12 6z" fill="var(--bg)"/></svg>Motilapp</a>
<?php if ($cuenta): ?>
<?php if (!$enPanel): ?><a class="in" href="<?= url("/$cuenta") ?>">Mi panel</a><?php endif ?>
<button class="in" data-post="<?= url('/salir') ?>">Salir</button>
<?php else: ?>
<a class="in" href="<?= url('/entrar') ?>">Entrar</a><a class="btn sm lg" style="line-height:30px" href="<?= url('/registro') ?>">Registrar mi barbería</a>
<?php endif ?>
</div></header>
<main id="main"><?= $contenido ?></main>
<footer id="foot"><div class="wrap">Motilapp. Reserva en línea y paga en el local.</div></footer>
<dialog id="dlg" aria-labelledby="dlg-t"></dialog>
<div id="toast" role="status" aria-live="polite"></div>
<script src="<?= recurso('js/jquery.min.js') ?>"></script>
<script src="<?= recurso('js/motilapp.js') ?>"></script>
<?php foreach ($js ?? [] as $archivo): ?>
<script src="<?= recurso("js/$archivo.js") ?>"></script>
<?php endforeach ?>
</body>
</html>
