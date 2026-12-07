<?php

use App\Models\Usuario;
use App\View\Components\Navegacion;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Spec 017, historia 1: navegación por rol (FR-002). Cada opción sigue la Gate o la Policy
 * que protege su ruta (specs 002, 003 y 005).
 */

it('muestra al Superadmin todas las opciones, su nombre y cerrar sesión', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Torres']);

    get(route('inicio'))
        ->assertOk()
        ->assertSee('aria-label="Principal"', false)
        ->assertSeeTextInOrder(array_column(Navegacion::OPCIONES, 'texto'))
        ->assertSeeText('Ana Torres')
        ->assertSee('action="'.route('sesion.cerrar').'"', false)
        ->assertSeeText('Cerrar sesión');
});

it('oculta a quien no es Superadmin lo que sus Gates y Policies no permiten', function (bool $esGerente) {
    $fabrica = Usuario::factory();
    actingAs(($esGerente ? $fabrica->gerente() : $fabrica)->create());

    get(route('inicio'))
        ->assertOk()
        ->assertSee('href="'.route('proyectos.index').'"', false)
        ->assertDontSee('href="'.route('usuarios.index').'"', false)
        ->assertDontSee('href="'.route('auditoria.index').'"', false)
        ->assertDontSee('href="'.route('configuracion.fases').'"', false);
})->with([
    'gerente de proyecto' => true,
    'sin rol global' => false,
]);

it('marca como actual la opción de la sección en la que se está', function () {
    iniciarComoSuperadmin();

    $html = (string) get(route('usuarios.create'))->getContent();

    expect($html)->toMatch('/<a[^>]*href="'.preg_quote(route('usuarios.index'), '/').'"[^>]*aria-current="page"/')
        ->and($html)->not->toMatch('/<a[^>]*href="'.preg_quote(route('proyectos.index'), '/').'"[^>]*aria-current="page"/');
});

it('no muestra navegación sin sesión', function () {
    get(route('sesion.crear'))->assertOk()->assertDontSee('aria-label="Principal"', false);
});
