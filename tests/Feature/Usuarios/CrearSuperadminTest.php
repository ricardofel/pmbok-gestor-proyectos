<?php

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\artisan;

it('crea el primer Superadmin desde la consola y lo registra en la bitácora como hecho por el sistema', function () {
    artisan('usuarios:crear-superadmin')
        ->expectsQuestion('Nombre', 'Ana Admin')
        ->expectsQuestion('Correo', ' ANA@example.com ')
        ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'contrasena-segura')
        ->expectsQuestion('Repite la contraseña', 'contrasena-segura')
        ->expectsOutputToContain('Superadmin creado: ana@example.com')
        ->assertSuccessful();

    $usuario = Usuario::sole();
    expect($usuario->nombre)->toBe('Ana Admin')
        ->and($usuario->correo)->toBe('ana@example.com')
        ->and($usuario->esSuperadmin())->toBeTrue()
        ->and($usuario->activo)->toBeTrue()
        ->and(Hash::check('contrasena-segura', $usuario->password))->toBeTrue();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe(AccionAuditoria::Alta)
        ->and($registro->usuario_id)->toBeNull()
        ->and($registro->entidad_id)->toBe($usuario->id)
        ->and($registro->valor_anterior)->toBeNull()
        ->and($registro->valor_nuevo)->toBe([
            'nombre' => 'Ana Admin',
            'correo' => 'ana@example.com',
            'rol' => 'superadmin',
            'activo' => true,
        ]);
});

it('acepta el nombre y el correo como opciones', function () {
    artisan('usuarios:crear-superadmin', ['--nombre' => 'Ana Admin', '--correo' => 'ana@example.com'])
        ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'contrasena-segura')
        ->expectsQuestion('Repite la contraseña', 'contrasena-segura')
        ->assertSuccessful();

    expect(Usuario::sole()->correo)->toBe('ana@example.com');
});

it('no crea nada si el correo ya tiene cuenta', function () {
    Usuario::factory()->create(['correo' => 'ana@example.com']);

    artisan('usuarios:crear-superadmin', ['--nombre' => 'Ana Admin', '--correo' => 'ANA@example.com'])
        ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'contrasena-segura')
        ->expectsQuestion('Repite la contraseña', 'contrasena-segura')
        ->expectsOutputToContain('El correo ya está en uso.')
        ->assertFailed();

    expect(Usuario::count())->toBe(1)
        ->and(RegistroAuditoria::count())->toBe(0);
});

it('no crea nada si la contraseña es corta o no coincide', function (string $contrasena, string $repetida) {
    artisan('usuarios:crear-superadmin', ['--nombre' => 'Ana Admin', '--correo' => 'ana@example.com'])
        ->expectsQuestion('Contraseña (mínimo 8 caracteres)', $contrasena)
        ->expectsQuestion('Repite la contraseña', $repetida)
        ->assertFailed();

    expect(Usuario::count())->toBe(0);
})->with([
    'corta' => ['corta', 'corta'],
    'no coincide' => ['contrasena-segura', 'otra-contrasena'],
]);
