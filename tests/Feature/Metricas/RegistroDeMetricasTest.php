<?php

use App\Models\Proyecto;
use App\Services\Metricas;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\get;

/*
 * Registro de las métricas de cada petición (spec 011, FR-001 a FR-003 y FR-006 a FR-008;
 * contracts/metricas-http.md).
 */

function metricasRegistradas(): string
{
    return app(Metricas::class)->exponer();
}

it('registra cada petición con su método, el patrón de su ruta y su código', function () {
    get('/estado')->assertOk();

    expect(metricasRegistradas())
        ->toContain('pmbok_http_duracion_segundos_count{metodo="GET",ruta="/estado",codigo="200"} 1')
        ->toContain('pmbok_http_memoria_pico_bytes_count{ruta="/estado"} 1');
});

it('agrupa por el patrón de la ruta y no por el proyecto concreto', function () {
    iniciarComoSuperadmin();
    $proyecto = Proyecto::factory()->create();

    get(route('proyectos.show', $proyecto))->assertOk();

    $metricas = metricasRegistradas();

    expect($metricas)->toContain('ruta="/proyectos/{proyecto}",codigo="200"} 1')
        ->and($metricas)->not->toContain((string) $proyecto->id);
});

it('agrupa las direcciones que no existen bajo sin-ruta', function () {
    get('/no-existe/'.str_repeat('x', 12))->assertNotFound();

    $metricas = metricasRegistradas();

    expect($metricas)->toContain('pmbok_http_duracion_segundos_count{metodo="GET",ruta="sin-ruta",codigo="404"} 1')
        ->and($metricas)->not->toContain('no-existe');
});

it('cuenta las respuestas de error del servidor con su código', function () {
    simularMongoDbCaido();

    get('/estado')->assertServiceUnavailable();

    expect(metricasRegistradas())->toContain('pmbok_http_duracion_segundos_count{metodo="GET",ruta="/estado",codigo="503"} 1');
});

it('no cuenta las peticiones de las propias métricas', function () {
    get('/metrics')->assertOk();
    get('/metrics')->assertOk();

    expect(metricasRegistradas())->not->toContain('ruta="/metrics"');
});

it('atiende la petición aunque falle el almacén de métricas y lo deja en el registro', function () {
    $log = Log::spy();
    usarAlmacenDeMetricasRoto();

    get('/estado')->assertOk();

    $log->shouldHaveReceived('warning')->withArgs(
        fn (string $mensaje): bool => str_starts_with($mensaje, 'metricas: no se pudo registrar la petición'),
    )->once();
});
