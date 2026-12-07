<?php

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Notifications\EnlaceDeContrasena;
use App\Services\GestionDeUsuarios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;

it('da de alta a una persona activa, sin contraseña, le envía el enlace y lo registra', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    Notification::fake();

    $usuario = $gestion->darDeAlta($superadmin, 'Gerente Uno', 'gerente@example.com', Rol::Administrador);

    expect($usuario->activo)->toBeTrue()
        ->and($usuario->rol)->toBe(Rol::Administrador)
        ->and($usuario->password)->toBeNull();
    Notification::assertSentTo($usuario, EnlaceDeContrasena::class);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe(AccionAuditoria::Alta)
        ->and($registro->usuario_id)->toBe($superadmin->id)
        ->and($registro->entidad)->toBe('usuario')
        ->and($registro->entidad_id)->toBe($usuario->id)
        ->and($registro->valor_anterior)->toBeNull()
        ->and($registro->valor_nuevo)->toBe([
            'nombre' => 'Gerente Uno',
            'correo' => 'gerente@example.com',
            'rol' => 'administrador',
            'activo' => true,
        ]);
});

it('registra la edición solo con los campos que cambian', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $usuario = Usuario::factory()->create(['nombre' => 'Ana', 'correo' => 'ana@example.com']);

    $gestion->actualizar($superadmin, $usuario, 'Ana María', 'ana@example.com', null);

    $registro = RegistroAuditoria::sole();
    expect($usuario->fresh()?->nombre)->toBe('Ana María')
        ->and($registro->accion)->toBe(AccionAuditoria::Edicion)
        ->and($registro->valor_anterior)->toBe(['nombre' => 'Ana'])
        ->and($registro->valor_nuevo)->toBe(['nombre' => 'Ana María']);
});

it('registra el cambio de rol con el rol anterior y el nuevo', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $usuario = Usuario::factory()->gerente()->create();

    $gestion->actualizar($superadmin, $usuario, $usuario->nombre, $usuario->correo, null);

    $registro = RegistroAuditoria::sole();
    expect($usuario->fresh()?->rol)->toBeNull()
        ->and($registro->accion)->toBe(AccionAuditoria::CambioRol)
        ->and($registro->valor_anterior)->toBe(['rol' => 'administrador'])
        ->and($registro->valor_nuevo)->toBe(['rol' => null]);
});

it('registra por separado la edición y el cambio de rol hechos a la vez', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $usuario = Usuario::factory()->create(['correo' => 'ana@example.com']);

    $gestion->actualizar($superadmin, $usuario, $usuario->nombre, 'ana.maria@example.com', Rol::Administrador);

    expect(RegistroAuditoria::orderBy('accion')->pluck('accion')->all())
        ->toBe([AccionAuditoria::CambioRol, AccionAuditoria::Edicion]);
});

it('no registra nada si no cambia ningún campo', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $usuario = Usuario::factory()->gerente()->create();

    $gestion->actualizar($superadmin, $usuario, $usuario->nombre, $usuario->correo, Rol::Administrador);

    expect(RegistroAuditoria::count())->toBe(0);
});

it('da de baja sin borrar y reactiva, con su registro cada vez', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $usuario = Usuario::factory()->create();

    $gestion->desactivar($superadmin, $usuario);
    expect($usuario->fresh()?->activo)->toBeFalse();

    $gestion->reactivar($superadmin, $usuario);
    expect($usuario->fresh()?->activo)->toBeTrue();

    $baja = RegistroAuditoria::where('accion', AccionAuditoria::Baja->value)->sole();
    $reactivacion = RegistroAuditoria::where('accion', AccionAuditoria::Reactivacion->value)->sole();
    expect(RegistroAuditoria::count())->toBe(2)
        ->and($baja->entidad_id)->toBe($usuario->id)
        ->and($baja->valor_anterior)->toBe(['activo' => true])
        ->and($baja->valor_nuevo)->toBe(['activo' => false])
        ->and($reactivacion->valor_anterior)->toBe(['activo' => false])
        ->and($reactivacion->valor_nuevo)->toBe(['activo' => true]);
});

it('no registra una baja de quien ya está de baja ni una reactivación de quien está activo', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $gestion->desactivar($superadmin, Usuario::factory()->inactivo()->create());
    $gestion->reactivar($superadmin, Usuario::factory()->create());

    expect(RegistroAuditoria::count())->toBe(0);
});

it('impide al Superadmin cambiarse el rol o darse de baja', function (Closure $accion) {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    expect(fn () => $accion($gestion, $superadmin))->toThrow(AuthorizationException::class);

    $superadmin = $superadmin->fresh();
    expect($superadmin?->rol)->toBe(Rol::Superadmin)
        ->and($superadmin?->activo)->toBeTrue()
        ->and(RegistroAuditoria::count())->toBe(0);
})->with([
    'cambiarse el rol' => fn (GestionDeUsuarios $gestion, Usuario $yo) => $gestion->actualizar($yo, $yo, $yo->nombre, $yo->correo, Rol::Administrador),
    'darse de baja' => fn (GestionDeUsuarios $gestion, Usuario $yo) => $gestion->desactivar($yo, $yo),
]);

it('deja al Superadmin cambiar su propio nombre', function () {
    $gestion = app(GestionDeUsuarios::class);
    $superadmin = Usuario::factory()->superadmin()->create();
    $gestion->actualizar($superadmin, $superadmin, 'Nuevo Nombre', $superadmin->correo, Rol::Superadmin);

    expect($superadmin->fresh()?->nombre)->toBe('Nuevo Nombre');
});
