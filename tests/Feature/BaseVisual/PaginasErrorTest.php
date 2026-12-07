<?php

use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;

/*
 * Spec 017, historia 3: páginas de error del tema (FR-011).
 */

it('muestra la página 403 con el layout cuando se deniega el acceso', function () {
    Route::get('/prohibido', fn () => abort(403));

    get('/prohibido')
        ->assertForbidden()
        ->assertSee('<html lang="es"', false)
        ->assertSee('resources/css/app.css', false)
        ->assertSee('<main id="contenido"', false)
        ->assertSeeText('No tienes permiso para ver esta página')
        ->assertSeeText('Volver al inicio');
});

it('muestra la página 404 con el layout cuando la dirección no existe', function () {
    get('/esta-pagina-no-existe')
        ->assertNotFound()
        ->assertSee('<html lang="es"', false)
        ->assertSee('resources/css/app.css', false)
        ->assertSee('<main id="contenido"', false)
        ->assertSeeText('Página no encontrada')
        ->assertSeeText('Volver al inicio');
});

it('muestra la página 500 con el layout y sin datos internos cuando la aplicación falla', function () {
    config(['app.debug' => false]);
    Route::get('/falla', fn () => throw new RuntimeException('Detalle interno secreto'));

    get('/falla')
        ->assertStatus(500)
        ->assertSee('<html lang="es"', false)
        ->assertSee('<main id="contenido"', false)
        ->assertSeeText('Algo salió mal')
        ->assertDontSee('Detalle interno secreto')
        ->assertDontSee('RuntimeException');
});
