<?php

use App\Services\Metricas;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APCng;
use Prometheus\Storage\InMemory;

/*
 * Servicio de métricas de Prometheus (spec 011, data-model «Métricas de la aplicación»).
 */

function metricasEnMemoria(): Metricas
{
    return new Metricas(
        new CollectorRegistry(new InMemory, false),
        'pmbok',
        cubosDuracion: [0.1, 0.5, 1.0],
        cubosMemoria: [2097152.0, 4194304.0],
    );
}

it('registra la duración con método, patrón de ruta y código', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', 'proyectos/{proyecto}', 200, 0.3, 3_000_000);

    expect($metricas->exponer())
        ->toContain('# TYPE pmbok_http_duracion_segundos histogram')
        ->toContain('pmbok_http_duracion_segundos_bucket{metodo="GET",ruta="/proyectos/{proyecto}",codigo="200",le="0.1"} 0')
        ->toContain('pmbok_http_duracion_segundos_bucket{metodo="GET",ruta="/proyectos/{proyecto}",codigo="200",le="0.5"} 1')
        ->toContain('pmbok_http_duracion_segundos_count{metodo="GET",ruta="/proyectos/{proyecto}",codigo="200"} 1');
});

it('registra la memoria máxima de la petición por patrón de ruta', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', 'estado', 200, 0.01, 3_000_000);

    expect($metricas->exponer())
        ->toContain('# TYPE pmbok_http_memoria_pico_bytes histogram')
        ->toContain('pmbok_http_memoria_pico_bytes_bucket{ruta="/estado",le="2097152"} 0')
        ->toContain('pmbok_http_memoria_pico_bytes_bucket{ruta="/estado",le="4194304"} 1');
});

it('usa los cubos que recibe', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', 'estado', 200, 2.0, 1_000);

    $texto = $metricas->exponer();

    expect($texto)
        ->toContain('pmbok_http_duracion_segundos_bucket{metodo="GET",ruta="/estado",codigo="200",le="1"} 0')
        ->toContain('pmbok_http_duracion_segundos_bucket{metodo="GET",ruta="/estado",codigo="200",le="+Inf"} 1')
        ->and($texto)->not->toContain('le="0.005"');
});

it('agrupa las peticiones sin ruta bajo sin-ruta', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', null, 404, 0.01, 1_000);

    expect($metricas->exponer())->toContain('pmbok_http_duracion_segundos_count{metodo="GET",ruta="sin-ruta",codigo="404"} 1');
});

it('pone la barra inicial al patrón de la raíz sin duplicarla', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', '/', 302, 0.01, 1_000);

    expect($metricas->exponer())->toContain('ruta="/",codigo="302"} 1');
});

it('registra los métodos no estándar como OTRO y normaliza las mayúsculas', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('PROPFIND', 'estado', 405, 0.01, 1_000);
    $metricas->registrarPeticion('post', 'proyectos', 302, 0.01, 1_000);

    $texto = $metricas->exponer();

    expect($texto)
        ->toContain('metodo="OTRO",ruta="/estado",codigo="405"')
        ->toContain('metodo="POST",ruta="/proyectos",codigo="302"')
        ->and($texto)->not->toContain('PROPFIND');
});

it('no expone métricas por defecto de la librería como la versión de PHP', function () {
    $metricas = metricasEnMemoria();

    $metricas->registrarPeticion('GET', 'estado', 200, 0.01, 1_000);

    expect($metricas->exponer())->not->toContain('php_info');
});

it('expone un texto vacío si aún no hay peticiones', function () {
    expect(trim(metricasEnMemoria()->exponer()))->toBe('');
});

it('usa la memoria de la petición si se pide ese almacén', function () {
    expect(Metricas::almacen('memoria'))->toBeInstanceOf(InMemory::class);
});

it('usa APCu solo si la extensión está activa y, si no, la memoria de la petición', function () {
    $apcuActivo = function_exists('apcu_enabled') && apcu_enabled();

    expect(Metricas::almacen('apcu'))->toBeInstanceOf($apcuActivo ? APCng::class : InMemory::class)
        ->and(Metricas::apcuDisponible())->toBe($apcuActivo);
});
