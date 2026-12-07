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
