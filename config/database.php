<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Conexión por defecto
    |--------------------------------------------------------------------------
    |
    | La única base de datos del proyecto es MongoDB con el paquete oficial
    | mongodb/laravel-mongodb (RS-03). No hay conexiones SQL.
    |
    */

    'default' => env('DB_CONNECTION', 'mongodb'),

    'connections' => [

        'mongodb' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_URI', 'mongodb://mongodb:27017'),
            'database' => env('MONGODB_DATABASE', 'pmbok'),
            'options' => [
                // Sin respuesta del servidor en este tiempo, la operación falla en lugar de
                // esperar los 30 s (selección) o 10 s (conexión) por defecto del driver
                // (spec 001, research R6).
                'serverSelectionTimeoutMS' => (int) env('MONGODB_TIMEOUT_MS', 2000),
                'connectTimeoutMS' => (int) env('MONGODB_TIMEOUT_MS', 2000),
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Colección de migraciones
    |--------------------------------------------------------------------------
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
