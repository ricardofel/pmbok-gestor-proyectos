<?php

use Carbon\CarbonImmutable;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

it('responde 200 e indica que la aplicación funciona y la base de datos está conectada', function () {
    get('/estado')
        ->assertOk()
        ->assertSee('<html lang="es"', false)
        ->assertSeeText(config('app.name'))
        ->assertSeeTextInOrder([
            'Estado del sistema',
            'Todo funciona',
            'Aplicación',
            'En funcionamiento',
            'Base de datos',
            'Conectada',
        ]);
});

it('responde 503 e indica que la base de datos no está disponible cuando MongoDB no responde', function () {
    simularMongoDbCaido();

    get('/estado')
        ->assertServiceUnavailable()
        ->assertSeeTextInOrder([
            'Servicio degradado',
            'Aplicación',
            'En funcionamiento',
            'Base de datos',
            'No disponible',
        ]);
});

it('no muestra la cadena de conexión, el servidor ni detalles internos', function (bool $caida) {
    if ($caida) {
        simularMongoDbCaido();
    }

    get('/estado')
        ->assertDontSee('mongodb://', false)
        ->assertDontSee('127.0.0.1', false)
        ->assertDontSee('mongodb:27017', false)
        ->assertDontSee('Exception', false)
        ->assertDontSee('pmbok_test', false);
})->with([
    'base de datos disponible' => false,
    'base de datos caída' => true,
]);

it('pide que no se guarde en caché, porque comprueba en cada petición', function (bool $caida) {
    if ($caida) {
        simularMongoDbCaido();
    }

    expect(get('/estado')->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'base de datos disponible' => false,
    'base de datos caída' => true,
]);

it('no abre sesión ni fija cookies, para que las comprobaciones automáticas no acumulen sesiones', function () {
    get('/estado')->assertOk()->assertHeaderMissing('Set-Cookie');
});

it('muestra la hora de la comprobación', function () {
    travelTo(CarbonImmutable::parse('2026-12-07 10:30:15', 'America/Guayaquil'));

    get('/estado')->assertSeeText('07/12/2026 10:30:15');
});

it('lleva de la dirección principal a la página de estado', function () {
    get('/')->assertRedirect(route('estado'));
});

it('usa el layout y el tema de la base visual (spec 017)', function () {
    get('/estado')
        ->assertSee('resources/css/app.css', false)
        ->assertSee('<main id="contenido"', false)
        ->assertDontSee('<style', false);
});
