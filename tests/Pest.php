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
use App\Models\Membresia;
use App\Models\PlantillaFase;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\Metricas;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Prometheus\CollectorRegistry;
use Prometheus\Exception\StorageException;
use Prometheus\Storage\Adapter;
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
 * Un proyecto en la fase indicada con sus entregables obligatorios por defecto sin
 * completar, su gerente, un Aprobador y un Miembro (spec 007).
 *
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario, 3: Usuario}
 */
function proyectoEnTrabajo(Fase $fase = Fase::Ejecucion): array
{
    $entregables = match ($fase) {
        Fase::Ejecucion => ['Entregables presentados al cliente' => false, 'Registro de horas y costos' => false],
        Fase::SeguimientoYControl => ['Corte de valor ganado' => false, 'Solicitudes de cambio resueltas' => false],
        default => [],
    };

    $proyecto = Proyecto::factory()->enFase($fase, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;
    $miembro = Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador, $miembro];
}

/**
 * El primer mensaje del error de validación que lanza la acción.
 */
function mensajeDeValidacion(Closure $accion): string
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return (string) collect($error->errors())->flatten()->first();
    }

    throw new LogicException('Se esperaba un error de validación.');
}

/**
 * Sustituye el almacén de métricas por uno que falla en cada operación (spec 011, FR-008).
 */
function usarAlmacenDeMetricasRoto(): void
{
    $almacen = new class implements Adapter
    {
        public function collect(bool $sortMetrics = true): array
        {
            throw new StorageException('almacén de prueba roto');
        }

        public function updateSummary(array $data): void
        {
            throw new StorageException('almacén de prueba roto');
        }

        public function updateHistogram(array $data): void
        {
            throw new StorageException('almacén de prueba roto');
        }

        public function updateGauge(array $data): void
        {
            throw new StorageException('almacén de prueba roto');
        }

        public function updateCounter(array $data): void
        {
            throw new StorageException('almacén de prueba roto');
        }

        public function wipeStorage(): void {}
    };

    app()->instance(Metricas::class, new Metricas(new CollectorRegistry($almacen, false), 'pmbok', [0.1], [1.0]));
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
