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
    // Detrás de un proxy inverso todo llegaría desde su IP privada: entonces hay que cerrar
    // /metrics en el proxy o acotar estas redes a la de Prometheus.
    'redes_permitidas' => array_values(array_filter(array_map(
        'trim',
        explode(',', is_string($redesPermitidas) ? $redesPermitidas : ''),
    ))),

    // Prefijo de los nombres: pmbok_http_duracion_segundos, pmbok_http_memoria_pico_bytes.
    'espacio' => 'pmbok',

    'cubos_duracion' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0],

    // En MiB, más finos abajo: una petición de la app usa entre 1 y 4 MiB. APCu guarda los cubos
    // del primer registro: si se cambian, hay que reiniciar la app (docker compose restart app).
    'cubos_memoria' => array_map(
        fn (float $megas): float => $megas * $megabyte,
        [0.5, 1.0, 1.5, 2.0, 2.5, 3.0, 4.0, 6.0, 8.0, 16.0, 32.0, 64.0, 128.0],
    ),

    // Usuario de la prueba de carga (DatosDeCargaSeeder y docker/k6/carga.js; research R7).
    // Solo existe en los entornos de 'entornos'; en cualquier otro, el seeder se niega.
    'carga' => [
        'correo' => env('CARGA_CORREO', 'carga@pmbok.test'),
        'clave' => env('CARGA_CLAVE', 'carga-local-2026'),
        'entornos' => ['local', 'testing', 'ci'],
    ],
];
