<?php

declare(strict_types=1);

// Los mensajes de envío no distinguen si el correo tiene cuenta (spec 002, FR-007).
return [
    'reset' => 'Tu contraseña se ha cambiado. Ya puedes iniciar sesión.',
    'sent' => 'Si el correo tiene una cuenta activa, te hemos enviado un enlace para elegir tu contraseña. Caduca en 60 minutos.',
    'throttled' => 'Espera un minuto antes de pedir otro enlace.',
    'token' => 'El enlace no es válido o ha caducado. Pide otro.',
    'user' => 'El enlace no es válido o ha caducado. Pide otro.',
];
