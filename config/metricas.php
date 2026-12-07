<?php

declare(strict_types=1);

/*
 * Métricas de Prometheus de la aplicación (spec 011, research R1 a R3 y R13).
 * App\Services\Metricas las registra en cada petición y GET /metrics las expone.
 */

$redesPermitidas = env(
    'METRICAS_REDES_PERMITIDAS',
    '127.0.0.0/8,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7',
);

$megabyte = 1024 * 1024;

return [
    // apcu: memoria compartida entre los procesos de PHP-FPM (S-12). memoria: solo dura
    // la petición, para las pruebas. Sin APCu activo (la consola), se usa memoria.
    'almacen' => env('METRICAS_ALMACEN', 'apcu'),

    // Redes que pueden leer /metrics: Prometheus llega desde la red de contenedores y el
    // equipo local por el puerto publicado. Desde fuera, /metrics no existe (404).
    'redes_permitidas' => array_values(array_filter(array_map(
        'trim',
        explode(',', is_string($redesPermitidas) ? $redesPermitidas : ''),
    ))),

    // Prefijo de los nombres: pmbok_http_duracion_segundos, pmbok_http_memoria_pico_bytes.
    'espacio' => 'pmbok',

    'cubos_duracion' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0],

    'cubos_memoria' => array_map(
        fn (int $megas): float => (float) ($megas * $megabyte),
        [2, 4, 6, 8, 12, 16, 24, 32, 64, 128],
    ),
];
