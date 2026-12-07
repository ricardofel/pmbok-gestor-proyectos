<?php

use App\Enums\EnfoqueDesarrollo;
use App\Enums\Nivel;
use App\Enums\ResponsabilidadRaci;
use App\Models\Proyecto;

it('un proyecto sin acta, interesados, plan ni informe se lee sin error y vacío (edge case)', function () {
    $proyecto = Proyecto::factory()->create()->fresh();

    expect($proyecto->acta)->toBeNull()
        ->and($proyecto->interesados)->toBe([])
        ->and($proyecto->plan)->toBeNull()
        ->and($proyecto->informe_final)->toBeNull();
});

it('el acta se guarda dentro del proyecto y se lee con él (FR-001)', function () {
    $proyecto = Proyecto::factory()->conActa(aprobada: true)->create()->fresh();

    expect($proyecto->acta)->toHaveKeys([
        'objetivo', 'justificacion', 'alcance_alto_nivel', 'presupuesto_preliminar',
        'fecha_inicio', 'fecha_fin', 'supuestos', 'restricciones', 'aprobada', 'aprobacion',
    ])
        ->and($proyecto->acta['aprobada'])->toBeTrue()
        ->and($proyecto->acta['aprobacion'])->toHaveKeys(['fecha', 'usuario_id', 'comentario'])
        ->and($proyecto->acta['fecha_inicio'])->toMatch('/^\d{4}-\d{2}-\d{2}$/');
});

it('un acta sin aprobar no tiene aprobación', function () {
    $proyecto = Proyecto::factory()->conActa(aprobada: false)->create()->fresh();

    expect($proyecto->acta)->toHaveKey('aprobacion')
        ->and($proyecto->acta['aprobada'] ?? null)->toBeFalse()
        ->and($proyecto->acta['aprobacion'] ?? null)->toBeNull();
});

it('los interesados llevan id propio y poder e interés de la escala (FR-003, research R6)', function () {
    $proyecto = Proyecto::factory()->conInteresados(3)->create()->fresh();

    expect($proyecto->interesados)->toHaveCount(3)
        ->and(array_unique(array_column($proyecto->interesados, 'id')))->toHaveCount(3)
        ->and($proyecto->interesados[0]['rol'])->toBe('Sponsor');

    foreach ($proyecto->interesados as $interesado) {
        expect(Nivel::tryFrom($interesado['poder']))->not->toBeNull()
            ->and(Nivel::tryFrom($interesado['interes']))->not->toBeNull();
    }
});

it('el plan guarda el enfoque, la comunicación, los criterios y la RACI (FR-001)', function () {
    $proyecto = Proyecto::factory()->conPlan()->create()->fresh();

    expect(EnfoqueDesarrollo::tryFrom($proyecto->plan['enfoque'] ?? ''))->not->toBeNull()
        ->and($proyecto->plan['plan_comunicaciones'] ?? '')->not->toBe('')
        ->and($proyecto->plan['criterios_calidad'] ?? [])->not->toBeEmpty()
        ->and($proyecto->plan['raci'] ?? [])->not->toBeEmpty();

    foreach ($proyecto->plan['raci'] ?? [] as $asignacion) {
        expect(ResponsabilidadRaci::tryFrom($asignacion['responsabilidad']))->not->toBeNull();
    }
});
