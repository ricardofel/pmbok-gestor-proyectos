<?php

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Las pruebas de tests/Feature arrancan la aplicación de Laravel (TestCase);
| las de tests/Unit no la necesitan.
|
*/

use Illuminate\Support\Facades\Blade;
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

/**
 * Renderiza una plantilla Blade en línea (componentes y layout de la base visual, spec 017).
 *
 * @param  array<string, mixed>  $datos
 */
function renderizar(string $plantilla, array $datos = []): string
{
    return Blade::render($plantilla, $datos, deleteCachedView: true);
}
