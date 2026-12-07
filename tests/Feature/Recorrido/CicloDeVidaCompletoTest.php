<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/*
 * Recorrido de un proyecto de Inicio a Cierre por HTTP, con los roles reales (spec 013,
 * FR-007 y FR-008). Mientras no estén las specs 004 a 009, el gerente marca a mano los
 * entregables obligatorios; cada spec de fase sustituirá aquí su marca por su artefacto.
 */
it('lleva un proyecto de Inicio a Cierre: el gerente propone y el Aprobador aprueba cada fase', function () {
    foreach (Fase::cases() as $fase) {
        plantillaDeFase($fase, ["Primer entregable de {$fase->etiqueta()}", "Segundo entregable de {$fase->etiqueta()}"]);
    }
    $superadmin = Usuario::factory()->superadmin()->create();
    $gerente = Usuario::factory()->gerente()->create();
    $sponsor = Usuario::factory()->create(['nombre' => 'Sponsor del recorrido']);

    actingAs($superadmin);
    post(route('proyectos.store'), ['nombre' => 'Proyecto del recorrido', 'gerente_id' => $gerente->id])->assertRedirect();
    $proyecto = Proyecto::query()->where('nombre', 'Proyecto del recorrido')->firstOrFail();

    actingAs($gerente);
    post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => $sponsor->id, 'rol' => 'aprobador'])->assertSessionHasNoErrors();

    foreach (Fase::cases() as $fase) {
        $proyecto->refresh();
        expect($proyecto->fase_actual)->toBe($fase);
        [$primero, $segundo] = array_column($proyecto->faseEnCurso()['entregables'], 'clave');

        actingAs($gerente);
        post(route('proyectos.entregables.marcar', [$proyecto, $primero]), ['completado' => '1'])->assertSessionHasNoErrors();

        // FR-008: con un obligatorio pendiente no se puede avanzar.
        post(route('proyectos.avance.proponer', $proyecto))
            ->assertSessionHasErrors(['avance' => "Faltan entregables obligatorios: Segundo entregable de {$fase->etiqueta()}."]);
        expect($proyecto->fresh()?->estado)->toBe(EstadoProyecto::EnCurso);

        post(route('proyectos.entregables.marcar', [$proyecto, $segundo]), ['completado' => '1'])->assertSessionHasNoErrors();
        post(route('proyectos.avance.proponer', $proyecto), ['comentario' => "Fin de {$fase->etiqueta()}"])->assertSessionHasNoErrors();

        actingAs($sponsor);
        post(route('proyectos.avance.aprobar', $proyecto), ['comentario' => "Conforme con {$fase->etiqueta()}"])->assertSessionHasNoErrors();
    }

    $proyecto->refresh();
    expect($proyecto->estado)->toBe(EstadoProyecto::Archivado)
        ->and(array_map(fn (array $fase): bool => $fase['completada'], $proyecto->fases))->toBe([true, true, true, true, true])
        ->and(RegistroAuditoria::query()->where('entidad_id', $proyecto->id)->where('accion', AccionAuditoria::AprobacionAvance->value)->count())->toBe(5);

    actingAs($gerente);
    get(route('proyectos.show', $proyecto))->assertOk()->assertSeeText('El proyecto está archivado');
    post(route('proyectos.avance.proponer', $proyecto))->assertForbidden();
});
