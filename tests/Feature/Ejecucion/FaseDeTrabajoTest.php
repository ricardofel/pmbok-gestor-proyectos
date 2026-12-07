<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Services\FaseDeTrabajo;

it('admite cambios en la Ejecución y en el Seguimiento y control (FR-002)', function (Fase $fase) {
    [$proyecto] = proyectoEnTrabajo($fase);

    app(FaseDeTrabajo::class)->asegurar($proyecto);

    expect(app(FaseDeTrabajo::class)->admiteCambios($proyecto))->toBeTrue();
})->with([Fase::Ejecucion, Fase::SeguimientoYControl]);

it('no admite cambios en las demás fases y dice por qué (FR-002)', function (Fase $fase) {
    [$proyecto] = proyectoEnTrabajo($fase);

    expect(mensajeDeValidacion(fn () => app(FaseDeTrabajo::class)->asegurar($proyecto)))
        ->toBe("Esto es trabajo de la Ejecución y del Seguimiento y control, y el proyecto está en {$fase->etiqueta()}.")
        ->and(app(FaseDeTrabajo::class)->admiteCambios($proyecto))->toBeFalse();
})->with([Fase::Inicio, Fase::Planificacion, Fase::Cierre]);

it('no admite cambios en un proyecto archivado (edge case)', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->archivado()->create();

    expect(mensajeDeValidacion(fn () => app(FaseDeTrabajo::class)->asegurar($proyecto)))
        ->toBe('El proyecto está archivado y ya no admite cambios.')
        ->and(app(FaseDeTrabajo::class)->admiteCambios($proyecto))->toBeFalse();
});

it('completa el entregable obligatorio de la fase actual una sola vez (FR-015)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $fase = app(FaseDeTrabajo::class);

    $fase->completar($gerente, $proyecto, 'registro-de-horas-y-costos');
    $fase->completar($gerente, $proyecto, 'registro-de-horas-y-costos');

    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toBe(['entregables-presentados-al-cliente'])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::EntregableCompletado->value)->count())->toBe(1);
});

it('no hace nada si la fase actual no tiene ese entregable (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);

    app(FaseDeTrabajo::class)->completar($gerente, $proyecto, 'registro-de-horas-y-costos');

    expect($proyecto->fresh()?->entregablesPendientes())->toHaveCount(2)
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});

it('no marca el entregable mientras el avance espera la aprobación (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $proyecto->update(['estado' => EstadoProyecto::PendienteAprobacion]);

    app(FaseDeTrabajo::class)->completar($gerente, $proyecto, 'registro-de-horas-y-costos');

    expect($proyecto->fresh()?->entregablesPendientes())->toHaveCount(2);
});
