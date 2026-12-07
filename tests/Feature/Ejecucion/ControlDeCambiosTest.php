<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\Fase;
use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use App\Services\ControlDeCambios;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Datos de una propuesta que sube el presupuesto de 1000 a 1200.
 *
 * @return array{tipo_linea_base: TipoLineaBase, descripcion: string, justificacion: string, analisis_impacto: string, snapshot: array{partidas: list<array{concepto: string, monto: float}>}}
 */
function propuestaDeCosto(): array
{
    return [
        'tipo_linea_base' => TipoLineaBase::Costo,
        'descripcion' => 'Ampliar el presupuesto',
        'justificacion' => 'El cliente pidió un módulo de informes.',
        'analisis_impacto' => 'Dos semanas más de desarrollo.',
        'snapshot' => ['partidas' => [['concepto' => 'Desarrollo', 'monto' => 900.0], ['concepto' => 'Informes', 'monto' => 300.0]]],
    ];
}

/**
 * Un proyecto en Seguimiento y control con su línea base de costo de 1000 en la versión 1.
 *
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario, 3: Usuario, 4: LineaBase}
 */
function proyectoConPresupuesto(): array
{
    [$proyecto, $gerente, $aprobador, $miembro] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    $version1 = LineaBase::factory()->for($proyecto)->costo([600.0, 400.0])->aprobada()->create();

    return [$proyecto, $gerente, $aprobador, $miembro, $version1];
}

it('el gerente propone un cambio sobre una línea base vigente y queda en la bitácora (CU-25)', function () {
    [$proyecto, $gerente] = proyectoConPresupuesto();

    $solicitud = app(ControlDeCambios::class)->proponer($gerente, $proyecto, propuestaDeCosto());

    expect($solicitud->fresh()?->only(['estado', 'solicitante_id', 'tipo_linea_base', 'snapshot_propuesto']))
        ->toBe([
            'estado' => EstadoSolicitudCambio::Propuesta,
            'solicitante_id' => $gerente->id,
            'tipo_linea_base' => TipoLineaBase::Costo,
            'snapshot_propuesto' => propuestaDeCosto()['snapshot'],
        ])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::PropuestaCambio->value)->value('entidad_id'))->toBe($solicitud->id);
});

it('no deja proponer sobre una línea base sin versión vigente (escenario 1)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);

    expect(mensajeDeValidacion(fn () => app(ControlDeCambios::class)->proponer($gerente, $proyecto, propuestaDeCosto())))
        ->toBe('La línea base de costo todavía no está aprobada: no hay nada que cambiar.')
        ->and(SolicitudCambio::query()->count())->toBe(0);
});

it('al aprobar nace la versión 2 vigente y la 1 queda intacta en el historial (FR-009, SC-002)', function () {
    [$proyecto, $gerente, $aprobador, , $version1] = proyectoConPresupuesto();
    $cambios = app(ControlDeCambios::class);
    $solicitud = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());

    $version2 = $cambios->aprobar($aprobador, $proyecto, $solicitud);

    expect(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo)?->is($version2))->toBeTrue()
        ->and($version2->only(['version', 'solicitud_cambio_id']))->toBe(['version' => 2, 'solicitud_cambio_id' => $solicitud->id])
        ->and($version2->montoTotal())->toEqualWithDelta(1200.0, 0.001)
        ->and($version1->fresh()?->only(['vigente', 'snapshot']))->toBe(['vigente' => false, 'snapshot' => $version1->snapshot])
        ->and($version1->fresh()?->montoTotal())->toEqualWithDelta(1000.0, 0.001)
        ->and($solicitud->fresh()?->only(['estado', 'resuelta_por', 'linea_base_id']))
        ->toBe(['estado' => EstadoSolicitudCambio::Aprobada, 'resuelta_por' => $aprobador->id, 'linea_base_id' => $version2->id])
        ->and($solicitud->fresh()?->fecha_resolucion)->not->toBeNull()
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AprobacionCambio->value)->first()?->valor_nuevo)
        ->toMatchArray(['tipo' => 'costo', 'version' => 2]);
});

it('rechazar exige motivo y no cambia la línea base (escenario 2)', function () {
    [$proyecto, $gerente, $aprobador, , $version1] = proyectoConPresupuesto();
    $cambios = app(ControlDeCambios::class);
    $solicitud = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());

    $cambios->rechazar($aprobador, $proyecto, $solicitud, 'No hay presupuesto este trimestre.');

    expect($solicitud->fresh()?->only(['estado', 'motivo_rechazo']))
        ->toBe(['estado' => EstadoSolicitudCambio::Rechazada, 'motivo_rechazo' => 'No hay presupuesto este trimestre.'])
        ->and(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo)?->is($version1))->toBeTrue()
        ->and(LineaBase::query()->count())->toBe(1)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::RechazoCambio->value)->count())->toBe(1);
});

it('una solicitud solo se decide una vez, aunque dos Aprobadores decidan a la vez (escenario 3, edge case)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    $otroAprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;
    $cambios = app(ControlDeCambios::class);
    $solicitud = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());
    $leidaPorElOtro = SolicitudCambio::query()->findOrFail($solicitud->id);

    $cambios->aprobar($aprobador, $proyecto, $solicitud);

    expect(mensajeDeValidacion(fn () => $cambios->aprobar($otroAprobador, $proyecto, $leidaPorElOtro)))->toBe('Esta solicitud ya se decidió.')
        ->and(mensajeDeValidacion(fn () => $cambios->rechazar($otroAprobador, $proyecto, $leidaPorElOtro, 'Tarde')))->toBe('Esta solicitud ya se decidió.')
        ->and(LineaBase::query()->where('tipo', TipoLineaBase::Costo->value)->count())->toBe(2);
});

it('no deja proponer otro cambio sobre la misma línea base mientras haya uno pendiente (edge case)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    $cambios = app(ControlDeCambios::class);
    $primera = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());

    expect(mensajeDeValidacion(fn () => $cambios->proponer($gerente, $proyecto, propuestaDeCosto())))
        ->toBe('Ya hay una solicitud de cambio pendiente sobre la línea base de costo: hay que decidirla antes de proponer otra.')
        ->and(SolicitudCambio::query()->count())->toBe(1);

    $cambios->rechazar($aprobador, $proyecto, $primera, 'Mejor en el próximo trimestre.');
    $cambios->proponer($gerente, $proyecto, propuestaDeCosto());

    expect(SolicitudCambio::query()->count())->toBe(2);
});

it('si no se puede crear la versión nueva, la solicitud vuelve a quedar propuesta (P-09)', function () {
    [$proyecto, $gerente, $aprobador, , $version1] = proyectoConPresupuesto();
    $cambios = app(ControlDeCambios::class);
    $solicitud = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());
    LineaBase::creating(fn () => throw new RuntimeException('Sin conexión con la base de datos.'));

    expect(fn () => $cambios->aprobar($aprobador, $proyecto, $solicitud))->toThrow(RuntimeException::class);

    expect($solicitud->fresh()?->only(['estado', 'resuelta_por', 'fecha_resolucion', 'linea_base_id']))
        ->toBe(['estado' => EstadoSolicitudCambio::Propuesta, 'resuelta_por' => null, 'fecha_resolucion' => null, 'linea_base_id' => null])
        ->and(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo)?->is($version1))->toBeTrue();
});

it('al aprobar, la versión nueva es la única vigente y, si hubiera dos, cuenta la más reciente', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    $version2 = LineaBase::factory()->for($proyecto)->costo([1100.0])->version(2, true)->create();

    expect(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo)?->is($version2))->toBeTrue();

    $cambios = app(ControlDeCambios::class);
    $version3 = $cambios->aprobar($aprobador, $proyecto, $cambios->proponer($gerente, $proyecto, propuestaDeCosto()));

    expect(LineaBase::query()->where('vigente', true)->pluck('version')->all())->toBe([3])
        ->and($version3->version)->toBe(3);
});

it('completa el entregable de la fase cuando no queda ninguna solicitud pendiente (FR-015)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    LineaBase::factory()->for($proyecto)->cronograma()->aprobada()->create();
    $cambios = app(ControlDeCambios::class);
    $primera = $cambios->proponer($gerente, $proyecto, propuestaDeCosto());
    $segunda = $cambios->proponer($gerente, $proyecto, [
        ...propuestaDeCosto(),
        'tipo_linea_base' => TipoLineaBase::Cronograma,
        'snapshot' => ['actividades' => [['nombre' => 'Informes', 'inicio' => '2026-12-01', 'fin' => '2026-12-20', 'es_hito' => false]]],
    ]);

    $cambios->rechazar($aprobador, $proyecto, $primera, 'Duplicada');
    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toContain('solicitudes-de-cambio-resueltas');

    $cambios->aprobar($aprobador, $proyecto->fresh() ?? $proyecto, $segunda);
    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toBe(['corte-de-valor-ganado']);
});

it('el gerente propone y el Aprobador decide desde la pantalla', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    actingAs($gerente);

    from(route('proyectos.seguimiento', $proyecto))->post(route('proyectos.cambios.store', $proyecto), [
        'tipo_linea_base' => 'costo',
        'descripcion' => 'Ampliar el presupuesto',
        'justificacion' => 'Nuevo módulo.',
        'analisis_impacto' => 'Dos semanas más.',
        'contenido' => "Desarrollo; 900\nInformes; 300",
    ])->assertRedirect(route('proyectos.seguimiento', $proyecto))->assertSessionHas('exito');
    $solicitud = SolicitudCambio::query()->sole();
    get(route('proyectos.seguimiento', $proyecto))
        ->assertSeeText('La línea base de costo tiene una solicitud pendiente')
        ->assertDontSeeText('Cambiar la línea base de costo');

    actingAs($aprobador);
    get(route('proyectos.seguimiento', $proyecto))->assertOk()->assertSee('Ampliar el presupuesto')->assertSee('Aprobar');
    post(route('proyectos.cambios.aprobar', [$proyecto, $solicitud]))->assertRedirect(route('proyectos.seguimiento', $proyecto));

    expect(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo)?->version)->toBe(2);
    get(route('proyectos.seguimiento', $proyecto))->assertSeeInOrder(['Versión 2', '1.200,00', 'Versión 1', '1.000,00']);
});

it('un contenido mal escrito vuelve al formulario con el error de la línea', function () {
    [$proyecto, $gerente] = proyectoConPresupuesto();
    actingAs($gerente);

    from(route('proyectos.seguimiento', $proyecto))->post(route('proyectos.cambios.store', $proyecto), [
        'tipo_linea_base' => 'costo',
        'descripcion' => 'Ampliar',
        'justificacion' => 'Nuevo módulo.',
        'analisis_impacto' => 'Dos semanas más.',
        'contenido' => 'Desarrollo; mucho',
    ])->assertSessionHasErrors(['contenido' => 'Línea 1: el monto debe ser un número de 0 o más.']);

    expect(SolicitudCambio::query()->count())->toBe(0);
});

it('desde la pantalla, rechazar exige motivo y con él la solicitud queda rechazada (escenario 2)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConPresupuesto();
    $solicitud = app(ControlDeCambios::class)->proponer($gerente, $proyecto, propuestaDeCosto());
    actingAs($aprobador);

    from(route('proyectos.seguimiento', $proyecto))
        ->post(route('proyectos.cambios.rechazar', [$proyecto, $solicitud]), ['motivo' => ''])
        ->assertSessionHasErrors(['motivo']);
    expect($solicitud->fresh()?->estado)->toBe(EstadoSolicitudCambio::Propuesta);

    post(route('proyectos.cambios.rechazar', [$proyecto, $solicitud]), ['motivo' => '  Fuera del alcance acordado.  '])
        ->assertRedirect(route('proyectos.seguimiento', $proyecto))->assertSessionHas('exito');
    expect($solicitud->fresh()?->only(['estado', 'motivo_rechazo']))
        ->toBe(['estado' => EstadoSolicitudCambio::Rechazada, 'motivo_rechazo' => 'Fuera del alcance acordado.']);

    get(route('proyectos.seguimiento', $proyecto))->assertSeeText('Motivo: Fuera del alcance acordado.');
});

it('el gerente no aprueba su propia solicitud aunque sea Aprobador, y el Miembro no propone ni decide (escenarios 4 y 5)', function () {
    [$proyecto, $gerente, , $miembro] = proyectoConPresupuesto();
    Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id, 'usuario_id' => $gerente->id]);
    $solicitud = app(ControlDeCambios::class)->proponer($gerente, $proyecto, propuestaDeCosto());

    actingAs($gerente);
    post(route('proyectos.cambios.aprobar', [$proyecto, $solicitud]))->assertForbidden();

    actingAs($miembro);
    post(route('proyectos.cambios.store', $proyecto), ['tipo_linea_base' => 'costo'])->assertForbidden();
    post(route('proyectos.cambios.aprobar', [$proyecto, $solicitud]))->assertForbidden();
    post(route('proyectos.cambios.rechazar', [$proyecto, $solicitud]), ['motivo' => 'No'])->assertForbidden();

    expect($solicitud->fresh()?->estado)->toBe(EstadoSolicitudCambio::Propuesta);
});

it('una solicitud de otro proyecto en la dirección da 404 (edge case)', function () {
    [$proyecto, , $aprobador] = proyectoConPresupuesto();
    $ajena = SolicitudCambio::factory()->create();
    actingAs($aprobador);

    post(route('proyectos.cambios.aprobar', [$proyecto, $ajena]))->assertNotFound();
});
