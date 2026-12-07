<?php

use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;

/*
 * Matriz de permisos por proyecto de ADR-003 (contrato rutas-y-permisos, SC-002):
 * para cada papel, si puede ver, gestionar (update) y aprobar.
 */
it('aplica la matriz de permisos por proyecto', function (string $papel, bool $puedeVer, bool $puedeGestionar, bool $puedeAprobar) {
    $proyecto = Proyecto::factory()->create();

    $usuario = match ($papel) {
        'superadmin' => Usuario::factory()->superadmin()->create(),
        'gerente asignado' => $proyecto->gerente,
        'gerente de otro proyecto' => Proyecto::factory()->create()->gerente,
        'aprobador' => Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario,
        'miembro' => Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario,
        'aprobador de otro proyecto' => Membresia::factory()->aprobador()->create()->usuario,
        'sin relación' => Usuario::factory()->create(),
        'gerente asignado y aprobador' => Membresia::factory()->aprobador()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $proyecto->gerente_id,
        ])->usuario,
        'superadmin con membresía de Aprobador' => Membresia::factory()->aprobador()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => Usuario::factory()->superadmin()->create()->id,
        ])->usuario,
        'superadmin como gerente asignado' => Usuario::query()->findOrFail(
            tap($proyecto)->update(['gerente_id' => Usuario::factory()->superadmin()->create()->id])->gerente_id,
        ),
        default => throw new LogicException("Papel desconocido: {$papel}"),
    };

    $permisos = Gate::forUser($usuario);

    expect($permisos->allows('view', $proyecto))->toBe($puedeVer)
        ->and($permisos->allows('update', $proyecto))->toBe($puedeGestionar)
        ->and($permisos->allows('aprobar', $proyecto))->toBe($puedeAprobar);
})->with([
    'Superadmin: ve, no gestiona ni aprueba' => ['superadmin', true, false, false],
    'gerente asignado: ve y gestiona, no aprueba' => ['gerente asignado', true, true, false],
    'gerente de otro proyecto: nada' => ['gerente de otro proyecto', false, false, false],
    'Aprobador: ve y aprueba' => ['aprobador', true, false, true],
    'Miembro: solo ve' => ['miembro', true, false, false],
    'Aprobador de otro proyecto: nada' => ['aprobador de otro proyecto', false, false, false],
    'sin rol ni membresía: nada' => ['sin relación', false, false, false],
    'gerente asignado que además es Aprobador: no aprueba lo suyo' => ['gerente asignado y aprobador', true, true, false],
    'Superadmin con membresía de Aprobador: solo ve (DE-01)' => ['superadmin con membresía de Aprobador', true, false, false],
    'Superadmin puesto como gerente: solo ve (DE-01)' => ['superadmin como gerente asignado', true, false, false],
]);

/*
 * Habilidades de la spec 003 (contrato rutas-y-permisos de la 003).
 */
it('solo el Superadmin registra proyectos, los administra y configura las fases', function (string $papel, bool $esperado) {
    $proyecto = Proyecto::factory()->create();
    $usuario = match ($papel) {
        'superadmin' => Usuario::factory()->superadmin()->create(),
        'gerente asignado' => $proyecto->gerente,
        'aprobador' => Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario,
        default => throw new LogicException("Papel desconocido: {$papel}"),
    };
    $permisos = Gate::forUser($usuario);

    expect($permisos->allows('viewAny', Proyecto::class))->toBeTrue()
        ->and($permisos->allows('create', Proyecto::class))->toBe($esperado)
        ->and($permisos->allows('administrar', $proyecto))->toBe($esperado)
        ->and($permisos->allows('configurar-fases'))->toBe($esperado);
})->with([
    'Superadmin' => ['superadmin', true],
    'gerente asignado' => ['gerente asignado', false],
    'Aprobador' => ['aprobador', false],
]);

it('un proyecto archivado no lo gestiona ni lo administra nadie, pero se sigue viendo (FR-013)', function () {
    $proyecto = Proyecto::factory()->archivado()->create();
    $superadmin = Usuario::factory()->superadmin()->create();

    expect(Gate::forUser($proyecto->gerente)->allows('update', $proyecto))->toBeFalse()
        ->and(Gate::forUser($proyecto->gerente)->allows('view', $proyecto))->toBeTrue()
        ->and(Gate::forUser($superadmin)->allows('administrar', $proyecto))->toBeFalse()
        ->and(Gate::forUser($superadmin)->allows('view', $proyecto))->toBeTrue();
});

/*
 * Spec 005 (contrato rutas-y-permisos de la 005): CU-30 lo ven el gerente asignado y el
 * Superadmin en lectura (DE-08, ESC-02); CU-31, solo el Superadmin.
 */
it('el CMI del proyecto lo ven el gerente asignado y el Superadmin; el del portafolio, solo el Superadmin', function (string $papel, bool $cmiDelProyecto, bool $cmiDelPortafolio) {
    $proyecto = Proyecto::factory()->create();
    $usuario = match ($papel) {
        'superadmin' => Usuario::factory()->superadmin()->create(),
        'gerente asignado' => $proyecto->gerente,
        'aprobador' => Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario,
        'miembro' => Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario,
        'otro gerente' => Proyecto::factory()->create()->gerente,
        default => throw new LogicException("Papel desconocido: {$papel}"),
    };

    expect(Gate::forUser($usuario)->allows('verCmi', $proyecto))->toBe($cmiDelProyecto)
        ->and(Gate::forUser($usuario)->allows('ver-cmi-portafolio'))->toBe($cmiDelPortafolio);
})->with([
    'Superadmin' => ['superadmin', true, true],
    'gerente asignado' => ['gerente asignado', true, false],
    'Aprobador' => ['aprobador', false, false],
    'Miembro' => ['miembro', false, false],
    'gerente de otro proyecto' => ['otro gerente', false, false],
]);

it('el gerente sigue viendo el CMI de su proyecto archivado', function () {
    $proyecto = Proyecto::factory()->archivado()->create();

    expect(Gate::forUser($proyecto->gerente)->allows('verCmi', $proyecto))->toBeTrue();
});
