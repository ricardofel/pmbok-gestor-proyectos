<?php

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('cierra la sesión, vuelve al inicio de sesión y lo registra en la bitácora', function () {
    $usuario = Usuario::factory()->create();
    actingAs($usuario);

    post(route('sesion.cerrar'))->assertRedirect(route('sesion.crear'));

    assertGuest();
    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe(AccionAuditoria::CierreSesion)
        ->and($registro->usuario_id)->toBe($usuario->id);
});

it('solo cierra la sesión con un formulario, no con un enlace', function () {
    actingAs(Usuario::factory()->create());

    get('/cerrar-sesion')->assertMethodNotAllowed();
});

it('cierra la sesión de un usuario desactivado en su siguiente petición', function () {
    $usuario = Usuario::factory()->create();
    actingAs($usuario);
    $usuario->update(['activo' => false]);

    get(route('inicio'))
        ->assertRedirect(route('sesion.crear'))
        ->assertSessionHas('aviso');

    assertGuest();
});
