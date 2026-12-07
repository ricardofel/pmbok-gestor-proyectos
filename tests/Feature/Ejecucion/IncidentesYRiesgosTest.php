<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoIncidente;
use App\Enums\EstadoRiesgo;
use App\Enums\Fase;
use App\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Services\IncidentesYRiesgos;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('registra un incidente abierto y lo resuelve una sola vez (CU-21, FR-012)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $servicio = app(IncidentesYRiesgos::class);

    $incidente = $servicio->registrarIncidente($gerente, $proyecto, [
        'descripcion' => 'El servidor de pruebas no arranca',
        'prioridad' => PrioridadIncidente::Alta,
        'responsable' => 'Equipo de infraestructura',
    ]);
    $servicio->resolverIncidente($gerente, $proyecto, $incidente, 'Se amplió la memoria.');

    expect($incidente->fresh()?->only(['estado', 'prioridad', 'resolucion']))
        ->toBe(['estado' => EstadoIncidente::Resuelto, 'prioridad' => PrioridadIncidente::Alta, 'resolucion' => 'Se amplió la memoria.'])
        ->and($incidente->fresh()?->fecha_resolucion)->not->toBeNull()
        ->and(mensajeDeValidacion(fn () => $servicio->resolverIncidente($gerente, $proyecto, $incidente, 'Otra vez')))
        ->toBe('El incidente ya está resuelto.')
        ->and(RegistroAuditoria::query()->whereIn('accion', [AccionAuditoria::AltaIncidente->value, AccionAuditoria::ResolucionIncidente->value])->count())->toBe(2);
});

it('dos resoluciones a la vez del mismo incidente: solo cuenta la primera (P-09)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $servicio = app(IncidentesYRiesgos::class);
    $incidente = Incidente::factory()->for($proyecto)->create();
    $leidoEnOtraPestana = Incidente::query()->findOrFail($incidente->id);

    $servicio->resolverIncidente($gerente, $proyecto, $incidente, 'Primera');

    expect(mensajeDeValidacion(fn () => $servicio->resolverIncidente($gerente, $proyecto, $leidoEnOtraPestana, 'Segunda')))
        ->toBe('El incidente ya está resuelto.')
        ->and($incidente->fresh()?->resolucion)->toBe('Primera')
        ->and($incidente->fresh()?->fecha_resolucion)->toBeInstanceOf(DateTimeInterface::class);
});

it('cierra y reabre un riesgo del registro de riesgos (FR-013)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    $riesgo = Riesgo::factory()->for($proyecto)->conSeveridad(4, 5)->create();
    $servicio = app(IncidentesYRiesgos::class);

    $servicio->cambiarEstadoRiesgo($gerente, $proyecto, $riesgo, EstadoRiesgo::Cerrado);
    expect($riesgo->fresh()?->estado)->toBe(EstadoRiesgo::Cerrado);

    $servicio->cambiarEstadoRiesgo($gerente, $proyecto, $riesgo, EstadoRiesgo::Abierto);
    expect($riesgo->fresh()?->estado)->toBe(EstadoRiesgo::Abierto)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::CambioEstadoRiesgo->value)->first()?->valor_nuevo)
        ->toMatchArray(['estado' => 'cerrado']);
});

it('rechaza un incidente sin descripción (escenario 1)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.incidentes.store', $proyecto), ['descripcion' => '', 'prioridad' => 'alta'])
        ->assertSessionHasErrors(['descripcion']);

    expect(Incidente::query()->count())->toBe(0);
});

it('el gerente registra y resuelve incidentes y cambia riesgos desde las pantallas', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    $riesgo = Riesgo::factory()->for($proyecto)->conSeveridad(5, 5)->create(['descripcion' => 'Rotación del equipo']);
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.incidentes.store', $proyecto), ['descripcion' => 'Caída de la base de datos', 'prioridad' => 'media'])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto))->assertSessionHas('exito');
    $incidente = Incidente::query()->sole();
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.incidentes.resolver', [$proyecto, $incidente]), ['resolucion' => ''])
        ->assertSessionHasErrors(['resolucion']);
    post(route('proyectos.incidentes.resolver', [$proyecto, $incidente]), ['resolucion' => 'Reinicio del servicio'])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto));

    get(route('proyectos.seguimiento', $proyecto))->assertOk()->assertSeeInOrder(['Rotación del equipo', 'Alta', 'Abierto']);
    post(route('proyectos.riesgos.estado', [$proyecto, $riesgo]), ['estado' => 'cerrado'])
        ->assertRedirect(route('proyectos.seguimiento', $proyecto));

    expect($incidente->fresh()?->estado)->toBe(EstadoIncidente::Resuelto)
        ->and($riesgo->fresh()?->estado)->toBe(EstadoRiesgo::Cerrado);
});

it('solo el gerente asignado registra incidentes y cambia riesgos (SC-003)', function () {
    [$proyecto, , $aprobador, $miembro] = proyectoEnTrabajo();
    $incidente = Incidente::factory()->for($proyecto)->create();
    $riesgo = Riesgo::factory()->for($proyecto)->create();

    foreach ([$aprobador, $miembro] as $usuario) {
        actingAs($usuario);
        post(route('proyectos.incidentes.store', $proyecto), ['descripcion' => 'No', 'prioridad' => 'baja'])->assertForbidden();
        post(route('proyectos.incidentes.resolver', [$proyecto, $incidente]), ['resolucion' => 'No'])->assertForbidden();
        post(route('proyectos.riesgos.estado', [$proyecto, $riesgo]), ['estado' => 'cerrado'])->assertForbidden();
    }

    expect(Incidente::query()->count())->toBe(1)->and($riesgo->fresh()?->estado)->toBe(EstadoRiesgo::Abierto);
});

it('un incidente o un riesgo de otro proyecto en la dirección da 404 (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    actingAs($gerente);

    post(route('proyectos.incidentes.resolver', [$proyecto, Incidente::factory()->create()]), ['resolucion' => 'x'])->assertNotFound();
    post(route('proyectos.riesgos.estado', [$proyecto, Riesgo::factory()->create()]), ['estado' => 'cerrado'])->assertNotFound();
});
