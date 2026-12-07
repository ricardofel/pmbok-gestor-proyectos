<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoEntregable;
use App\Models\Entregable;
use App\Models\RegistroAuditoria;
use App\Services\EntregasAlCliente;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('el gerente crea un entregable pendiente, lo presenta y completa el entregable de la fase (CU-22, FR-011, FR-015)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregas = app(EntregasAlCliente::class);

    $entregable = $entregas->crear($gerente, $proyecto, 'Prototipo navegable');
    expect($entregable->fresh()?->estado)->toBe(EstadoEntregable::Pendiente);

    $entregas->presentar($gerente, $proyecto, $entregable);

    expect($entregable->fresh()?->estado)->toBe(EstadoEntregable::Presentado)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toBe(['registro-de-horas-y-costos'])
        ->and(RegistroAuditoria::query()->whereIn('accion', [AccionAuditoria::AltaEntregable->value, AccionAuditoria::PresentacionEntregable->value])->count())->toBe(2);
});

it('registra la conformidad del cliente con su evidencia (CU-23, FR-011)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregable = Entregable::factory()->for($proyecto)->estado(EstadoEntregable::Presentado)->create(['evidencias' => []]);

    app(EntregasAlCliente::class)->registrarConformidad($gerente, $proyecto, $entregable, true, 'Cumple lo pactado.', null);

    $evidencia = $entregable->fresh()?->evidencias[0];
    expect($entregable->fresh()?->estado)->toBe(EstadoEntregable::Aceptado)
        ->and($evidencia)->toMatchArray(['usuario_id' => $gerente->id, 'aceptado' => true, 'comentario' => 'Cumple lo pactado.', 'motivo' => null, 'adjunto' => null])
        ->and($evidencia['fecha'] ?? null)->toBeString()
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::ConformidadEntregable->value)->count())->toBe(1);
});

it('no registra la conformidad de un entregable sin presentar (escenario 1)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregable = Entregable::factory()->for($proyecto)->create();

    expect(mensajeDeValidacion(fn () => app(EntregasAlCliente::class)->registrarConformidad($gerente, $proyecto, $entregable, true, null, null)))
        ->toBe('Primero hay que presentar el entregable al cliente.')
        ->and($entregable->fresh()?->evidencias)->toBe([]);
});

it('un rechazo exige motivo, y el rechazado se vuelve a presentar hasta que se acepta (escenarios 2 y 3)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregas = app(EntregasAlCliente::class);
    $entregable = $entregas->crear($gerente, $proyecto, 'Manual de usuario');
    $entregas->presentar($gerente, $proyecto, $entregable);

    expect(mensajeDeValidacion(fn () => $entregas->registrarConformidad($gerente, $proyecto, $entregable, false, null, ' ')))
        ->toBe('Indica el motivo del rechazo.');

    $entregas->registrarConformidad($gerente, $proyecto, $entregable, false, null, 'Faltan capturas.');
    expect(mensajeDeValidacion(fn () => $entregas->registrarConformidad($gerente, $proyecto, $entregable, true, null, null)))
        ->toBe('Primero hay que presentar el entregable al cliente.');

    $entregas->presentar($gerente, $proyecto, $entregable);
    $entregas->registrarConformidad($gerente, $proyecto, $entregable, true, 'Ahora sí.', null);

    $final = $entregable->fresh();
    expect($final?->estado)->toBe(EstadoEntregable::Aceptado)
        ->and(array_column($final->evidencias ?? [], 'aceptado'))->toBe([false, true])
        ->and(array_column($final->evidencias ?? [], 'comentario'))->toBe(['', 'Ahora sí.']);
});

it('dos envíos a la vez no presentan dos veces ni registran dos conformidades (P-09)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregas = app(EntregasAlCliente::class);
    $entregable = $entregas->crear($gerente, $proyecto, 'Prototipo');
    $leidoEnOtraPestana = Entregable::query()->findOrFail($entregable->id);

    $entregas->presentar($gerente, $proyecto, $entregable);
    expect(mensajeDeValidacion(fn () => $entregas->presentar($gerente, $proyecto, $leidoEnOtraPestana)))
        ->toBe('Solo se presenta un entregable pendiente o rechazado.');

    $leidoEnOtraPestana = Entregable::query()->findOrFail($entregable->id);
    $entregas->registrarConformidad($gerente, $proyecto, $entregable, true, 'Conforme', null);
    expect(mensajeDeValidacion(fn () => $entregas->registrarConformidad($gerente, $proyecto, $leidoEnOtraPestana, false, null, 'Tarde')))
        ->toBe('Primero hay que presentar el entregable al cliente.')
        ->and($entregable->fresh()?->estado)->toBe(EstadoEntregable::Aceptado)
        ->and($entregable->fresh()->evidencias ?? [])->toHaveCount(1)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::PresentacionEntregable->value)->count())->toBe(1);
});

it('no presenta otra vez un entregable ya presentado o aceptado', function (EstadoEntregable $estado) {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $entregable = Entregable::factory()->for($proyecto)->estado($estado)->create();

    expect(mensajeDeValidacion(fn () => app(EntregasAlCliente::class)->presentar($gerente, $proyecto, $entregable)))
        ->toBe('Solo se presenta un entregable pendiente o rechazado.');
})->with([EstadoEntregable::Presentado, EstadoEntregable::Aceptado]);

it('el gerente trabaja los entregables desde la pantalla y el equipo los ve', function () {
    [$proyecto, $gerente, , $miembro] = proyectoEnTrabajo();
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))->post(route('proyectos.entregables.store', $proyecto), ['nombre' => 'Prototipo'])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto))->assertSessionHas('exito');
    $entregable = Entregable::query()->sole();
    post(route('proyectos.entregables.presentar', [$proyecto, $entregable]))->assertRedirect(route('proyectos.ejecucion', $proyecto));
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.entregables.conformidad', [$proyecto, $entregable]), ['aceptado' => '0', 'motivo' => ''])
        ->assertSessionHasErrors(['motivo']);
    post(route('proyectos.entregables.conformidad', [$proyecto, $entregable]), ['aceptado' => '1', 'comentario' => 'Conforme'])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto));

    actingAs($miembro);
    get(route('proyectos.ejecucion', $proyecto))->assertOk()->assertSee('Prototipo')->assertSee('Aceptado')->assertDontSee('Nuevo entregable');
    post(route('proyectos.entregables.store', $proyecto), ['nombre' => 'No'])->assertForbidden();
    post(route('proyectos.entregables.presentar', [$proyecto, $entregable]))->assertForbidden();

    expect($entregable->fresh()?->estado)->toBe(EstadoEntregable::Aceptado);
});

it('un entregable de otro proyecto en la dirección da 404 (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    actingAs($gerente);

    post(route('proyectos.entregables.presentar', [$proyecto, Entregable::factory()->create()]))->assertNotFound();
});
