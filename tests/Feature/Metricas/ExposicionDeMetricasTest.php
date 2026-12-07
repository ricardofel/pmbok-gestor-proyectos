<?php

use App\Models\Proyecto;

use function Pest\Laravel\get;
use function Pest\Laravel\withServerVariables;

/*
 * GET /metrics: formato, acceso solo desde la red interna y contenido sin datos personales
 * (spec 011, FR-004 a FR-006 y FR-008; contracts/metricas-http.md).
 */

it('expone las métricas en el formato de texto de Prometheus', function () {
    get('/estado');

    get('/metrics')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=UTF-8')
        ->assertSee('# TYPE pmbok_http_duracion_segundos histogram', false);
});

it('responde a las redes internas', function (string $ip) {
    withServerVariables(['REMOTE_ADDR' => $ip]);

    get('/metrics')->assertOk();
})->with([
    'bucle local' => '127.0.0.1',
    'red de contenedores' => '172.18.0.5',
    'red privada' => '192.168.1.20',
    'bucle local IPv6' => '::1',
]);

it('no existe para quien llega desde fuera de la red interna', function (string $ip) {
    withServerVariables(['REMOTE_ADDR' => $ip]);

    get('/metrics')->assertNotFound()->assertDontSee('pmbok_http', false);
})->with([
    'dirección pública' => '8.8.8.8',
    'IPv6 pública' => '2001:4860:4860::8888',
]);

it('no se fía de la cabecera X-Forwarded-For para dejar pasar a alguien de fuera', function () {
    withServerVariables(['REMOTE_ADDR' => '8.8.8.8']);

    get('/metrics', ['X-Forwarded-For' => '127.0.0.1'])->assertNotFound();
});

it('usa las redes permitidas de la configuración', function () {
    config(['metricas.redes_permitidas' => ['10.20.0.0/16']]);

    withServerVariables(['REMOTE_ADDR' => '10.20.3.4']);
    get('/metrics')->assertOk();

    withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    get('/metrics')->assertNotFound();
});

it('no abre sesión ni deja cookies', function () {
    get('/metrics')->assertOk()->assertCookieMissing(config('session.cookie'))->assertCookieMissing('XSRF-TOKEN');
});

it('no contiene identificadores de proyectos ni datos de las personas', function () {
    $superadmin = iniciarComoSuperadmin(['correo' => 'ana.metricas@example.com', 'nombre' => 'Ana Métricas']);
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto Confidencial']);
    get(route('proyectos.show', $proyecto))->assertOk();
    get(route('proyectos.cmi', $proyecto))->assertOk();

    get('/metrics')
        ->assertOk()
        ->assertDontSee((string) $proyecto->id, false)
        ->assertDontSee('Proyecto Confidencial', false)
        ->assertDontSee($superadmin->correo, false)
        ->assertDontSee('Ana Métricas', false);
});

it('responde 503 y lo deja en el registro si el almacén de métricas falla', function () {
    usarAlmacenDeMetricasRoto();

    get('/metrics')->assertServiceUnavailable()->assertDontSee('almacén de prueba roto');
});
