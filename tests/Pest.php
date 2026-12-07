<?php

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Las pruebas de tests/Feature arrancan la aplicación de Laravel (TestCase)
| y empiezan con la base de datos pmbok_test vacía; las de tests/Unit no
| necesitan ninguna de las dos cosas.
|
*/

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

/**
 * Apunta la conexión mongodb a un puerto sin servidor para probar el
 * comportamiento real del driver cuando la base de datos no responde.
 */
function simularMongoDbCaido(): void
{
    config([
        'database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1',
        'database.connections.mongodb.options.serverSelectionTimeoutMS' => 200,
    ]);

    DB::purge('mongodb');
}
