<?php

use function Pest\Laravel\get;

/*
 * Spec 017, historia 2: página de muestra solo en local (FR-012).
 */

it('enseña todos los componentes con datos de ejemplo en el entorno local', function () {
    app()['env'] = 'local';

    get('/muestra')
        ->assertOk()
        ->assertSee('<main id="contenido"', false)
        ->assertSeeText('Componentes de la base visual')
        ->assertSee('data-componente="boton"', false)
        ->assertSee('data-componente="campo"', false)
        ->assertSee('data-componente="tabla"', false)
        ->assertSee('data-componente="tarjeta"', false)
        ->assertSee('data-componente="insignia"', false)
        ->assertSee('data-componente="semaforo"', false)
        ->assertSee('data-componente="mensaje"', false)
        ->assertSee('data-componente="estado-vacio"', false)
        ->assertSee('<dialog', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSeeText('Fuera de meta');
});

it('responde 404 fuera del entorno local', function (string $entorno) {
    app()['env'] = $entorno;

    get('/muestra')->assertNotFound();
})->with(['testing', 'production']);
