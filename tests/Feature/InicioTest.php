<?php

use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('muestra el nombre y el rol de quien entra', function () {
    actingAs(Usuario::factory()->gerente()->create(['nombre' => 'Gerente Uno']));

    get(route('inicio'))
        ->assertOk()
        ->assertSee('<html lang="es"', false)
        ->assertSeeText('Gerente Uno')
        ->assertSeeText('Gerente de proyecto')
        ->assertSeeText('Cerrar sesión');
});

it('no muestra la gestión de usuarios ni la bitácora a quien no es Superadmin', function () {
    actingAs(Usuario::factory()->gerente()->create());

    get(route('inicio'))
        ->assertOk()
        ->assertDontSeeText('Bitácora')
        ->assertDontSee('/usuarios', false);
});

it('lleva de la dirección principal al inicio', function () {
    get('/')->assertRedirect(route('inicio'));
});
