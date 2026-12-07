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

use App\Enums\Fase;
use App\Models\PlantillaFase;
use App\Models\Usuario;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

/**
 * Crea un Superadmin, abre sesión con él y lo devuelve (spec 002).
 *
 * @param  array<string, mixed>  $atributos
 */
function iniciarComoSuperadmin(array $atributos = []): Usuario
{
    $superadmin = Usuario::factory()->superadmin()->create($atributos);
    actingAs($superadmin);

    return $superadmin;
}

/**
 * Configura los entregables obligatorios de una fase (spec 003), como haría el Superadmin.
 *
 * @param  list<string>  $nombres
 */
function plantillaDeFase(Fase $fase, array $nombres): void
{
    PlantillaFase::query()->updateOrCreate(['fase' => $fase->value], [
        'entregables' => array_map(fn (string $nombre): array => [
            'clave' => Str::slug($nombre),
            'nombre' => $nombre,
            'dominios' => ['planificacion'],
        ], $nombres),
    ]);
}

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
