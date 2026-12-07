<?php

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Auditoria;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

it('registra la acción con el usuario con sesión como autor, la fecha y los valores anterior y nuevo', function () {
    travelTo(CarbonImmutable::parse('2026-12-07 10:00:00'));
    $autor = Usuario::factory()->superadmin()->create();
    $afectado = Usuario::factory()->create();
    actingAs($autor);

    app(Auditoria::class)->registrar(
        AccionAuditoria::CambioRol,
        'usuario',
        $afectado->id,
        ['rol' => null],
        ['rol' => 'administrador'],
    );

    $registro = RegistroAuditoria::sole();
    expect($registro->usuario_id)->toBe($autor->id)
        ->and($registro->accion)->toBe(AccionAuditoria::CambioRol)
        ->and($registro->entidad)->toBe('usuario')
        ->and($registro->entidad_id)->toBe($afectado->id)
        ->and($registro->fecha->equalTo(now()))->toBeTrue()
        ->and($registro->valor_anterior)->toBe(['rol' => null])
        ->and($registro->valor_nuevo)->toBe(['rol' => 'administrador']);
});

it('registra como autor al usuario indicado, aunque no haya sesión', function () {
    $autor = Usuario::factory()->create();

    app(Auditoria::class)->registrar(AccionAuditoria::InicioSesion, 'usuario', $autor->id, autor: $autor);

    expect(RegistroAuditoria::sole()->usuario_id)->toBe($autor->id);
});

it('registra al sistema como autor cuando no hay sesión ni autor indicado', function () {
    app(Auditoria::class)->registrar(AccionAuditoria::Alta, 'usuario', 'id-del-usuario', null, ['nombre' => 'Ana']);

    expect(RegistroAuditoria::sole()->usuario_id)->toBeNull();
});

it('nunca guarda contraseñas ni tokens en los valores', function () {
    app(Auditoria::class)->registrar(
        AccionAuditoria::Edicion,
        'usuario',
        'id-del-usuario',
        ['nombre' => 'Ana', 'password' => 'resumen', 'remember_token' => 'abc'],
        ['nombre' => 'Ana María', 'password' => 'otro-resumen', 'token' => 'xyz'],
    );

    $registro = RegistroAuditoria::sole();
    expect($registro->valor_anterior)->toBe(['nombre' => 'Ana'])
        ->and($registro->valor_nuevo)->toBe(['nombre' => 'Ana María']);
});

it('no permite modificar un registro guardado', function () {
    $registro = app(Auditoria::class)->registrar(AccionAuditoria::Alta, 'usuario', 'id-del-usuario');

    $registro->entidad = 'otra';
    $registro->save();
})->throws(LogicException::class, 'no se modifican');

it('no permite borrar un registro guardado', function () {
    app(Auditoria::class)->registrar(AccionAuditoria::Alta, 'usuario', 'id-del-usuario')->delete();
})->throws(LogicException::class, 'no se borran');
