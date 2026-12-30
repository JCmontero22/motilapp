<?php
// Copia este archivo como config.php y pon tus datos.
return [
    'url' => 'https://motilapp.com', // sin barra al final
    'db' => [
        'host' => 'localhost',
        'nombre' => 'motilapp',
        'usuario' => 'motilapp',
        'clave' => '',
    ],
    // Tu cuenta de administrador. La clave debe tener al menos 12 caracteres.
    'admin' => ['correo' => '', 'clave' => ''],
    // Remitente de los correos para recuperar la contraseña. Créalo en tu hosting.
    'correo_desde' => 'no-responder@motilapp.com',
    'mostrar_errores' => false, // true solo en tu computador
];
