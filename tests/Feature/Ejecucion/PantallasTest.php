<?php

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/** Formularios que solo ve el gerente asignado mientras la fase admite cambios. */
const FORMULARIOS_DE_EJECUCION = ['Nueva tarea', 'Registrar entregable', 'Registrar incidente'];
const FORMULARIOS_DE_SEGUIMIENTO = ['Tomar el corte de hoy'];

it('el gerente, el equipo y el Superadmin ven las dos pantallas (FR-001)', function (string $quien) {
    [$proyecto, $gerente, $aprobador, $miembro] = proyectoEnTrabajo();
    $usuario = match ($quien) {
        'gerente' => $gerente,
        'aprobador' => $aprobador,
        'miembro' => $miembro,
        'superadmin' => Usuario::factory()->superadmin()->create(),
        default => throw new InvalidArgumentException("Caso desconocido: {$quien}"),
    };
    actingAs($usuario);

    get(route('proyectos.ejecucion', $proyecto))->assertOk()->assertSeeText('Ejecución');
    get(route('proyectos.seguimiento', $proyecto))->assertOk()->assertSeeText('Seguimiento y control');
    get(route('proyectos.show', $proyecto))->assertOk()
        ->assertSee(route('proyectos.ejecucion', $proyecto), false)
        ->assertSee(route('proyectos.seguimiento', $proyecto), false);
})->with(['gerente', 'aprobador', 'miembro', 'superadmin']);

it('quien no es del proyecto recibe 403 en las dos pantallas (FR-001)', function () {
    [$proyecto] = proyectoEnTrabajo();
    [, $otroGerente] = proyectoEnTrabajo();
    actingAs($otroGerente);

    get(route('proyectos.ejecucion', $proyecto))->assertForbidden();
    get(route('proyectos.seguimiento', $proyecto))->assertForbidden();
});

it('solo el gerente asignado ve los formularios (SC-003)', function () {
    [$proyecto, $gerente, $aprobador, $miembro] = proyectoEnTrabajo();

    actingAs($gerente);
    get(route('proyectos.ejecucion', $proyecto))->assertSeeTextInOrder(FORMULARIOS_DE_EJECUCION);
    get(route('proyectos.seguimiento', $proyecto))->assertSeeText(FORMULARIOS_DE_SEGUIMIENTO);

    foreach ([$aprobador, $miembro, Usuario::factory()->superadmin()->create()] as $usuario) {
        actingAs($usuario);
        $ejecucion = get(route('proyectos.ejecucion', $proyecto));
        $seguimiento = get(route('proyectos.seguimiento', $proyecto));

        foreach (FORMULARIOS_DE_EJECUCION as $formulario) {
            $ejecucion->assertDontSeeText($formulario);
        }
        $seguimiento->assertDontSeeText(FORMULARIOS_DE_SEGUIMIENTO[0]);
    }
});

it('fuera de la Ejecución y del Seguimiento las pantallas son de consulta y lo dicen (FR-016)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::Planificacion);
    actingAs($gerente);

    foreach (['proyectos.ejecucion', 'proyectos.seguimiento'] as $ruta) {
        get(route($ruta, $proyecto))->assertOk()
            ->assertSeeText('El proyecto está en Planificación.')
            ->assertSeeText('ahora es solo de consulta')
            ->assertDontSeeText('Nueva tarea')
            ->assertDontSeeText('Tomar el corte de hoy');
    }
});

it('un proyecto archivado se consulta pero no se cambia (FR-016)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $proyecto->update(['estado' => EstadoProyecto::Archivado]);
    actingAs($gerente);

    get(route('proyectos.ejecucion', $proyecto))->assertOk()
        ->assertSeeText('El proyecto está archivado: esta pantalla es solo de consulta.')
        ->assertDontSeeText('Nueva tarea');
});
