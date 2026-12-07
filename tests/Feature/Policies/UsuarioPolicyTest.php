<?php

use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;

/*
 * Permisos globales sobre los usuarios (contrato rutas-y-permisos, FR-016 y FR-021).
 */
it('deja al Superadmin gestionar a los demás usuarios', function () {
    $permisos = Gate::forUser(Usuario::factory()->superadmin()->create());
    $otro = Usuario::factory()->create();

    expect($permisos->allows('viewAny', Usuario::class))->toBeTrue()
        ->and($permisos->allows('create', Usuario::class))->toBeTrue()
        ->and($permisos->allows('update', $otro))->toBeTrue()
        ->and($permisos->allows('cambiarRol', $otro))->toBeTrue()
        ->and($permisos->allows('desactivar', $otro))->toBeTrue()
        ->and($permisos->allows('reactivar', $otro))->toBeTrue();
});

it('no deja al Superadmin cambiarse el rol ni darse de baja, pero sí editar su nombre y correo', function () {
    $superadmin = Usuario::factory()->superadmin()->create();
    $permisos = Gate::forUser($superadmin);

    expect($permisos->allows('update', $superadmin))->toBeTrue()
        ->and($permisos->allows('cambiarRol', $superadmin))->toBeFalse()
        ->and($permisos->allows('desactivar', $superadmin))->toBeFalse();
});

it('no deja gestionar usuarios a quien no es Superadmin', function (Closure $crearUsuario) {
    $permisos = Gate::forUser($crearUsuario());
    $otro = Usuario::factory()->create();

    expect($permisos->allows('viewAny', Usuario::class))->toBeFalse()
        ->and($permisos->allows('create', Usuario::class))->toBeFalse()
        ->and($permisos->allows('update', $otro))->toBeFalse()
        ->and($permisos->allows('cambiarRol', $otro))->toBeFalse()
        ->and($permisos->allows('desactivar', $otro))->toBeFalse()
        ->and($permisos->allows('reactivar', $otro))->toBeFalse();
})->with([
    'gerente de proyecto' => fn () => Usuario::factory()->gerente()->create(),
    'sin rol global' => fn () => Usuario::factory()->create(),
]);
