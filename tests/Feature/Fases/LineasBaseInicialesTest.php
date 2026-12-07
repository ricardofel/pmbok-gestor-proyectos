<?php

use App\Enums\AccionAuditoria;
use App\Enums\Fase;
use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\PlanificacionDelProyecto;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * @param  array<string, bool>  $entregables
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario}
 */
function crearProyectoParaLineasBase(array $entregables = ['Líneas base aprobadas' => false]): array
{
    $proyecto = Proyecto::factory()->enFase(Fase::Planificacion, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador];
}

it('permite proponer y quitar ítems en Alcance, Cronograma y Costo antes de la aprobación', function () {
    [$proyecto, $gerente] = crearProyectoParaLineasBase([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);

    actingAs($gerente);

    post(route('proyectos.planificacion.alcance.store', $proyecto), [
        'nombre' => 'Módulo de autenticación',
        'tipo' => 'paquete de trabajo',
        'prioridad' => 1,
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    post(route('proyectos.planificacion.cronograma.store', $proyecto), [
        'nombre' => 'Entrega del acta',
        'inicio' => '2026-12-15',
        'fin' => '2026-12-15',
        'es_hito' => '1',
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    post(route('proyectos.planificacion.costo.store', $proyecto), [
        'concepto' => 'Desarrollo backend',
        'monto' => 8500.50,
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    post(route('proyectos.planificacion.costo.store', $proyecto), [
        'concepto' => 'Infraestructura',
        'monto' => 1500.00,
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $alcance = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', TipoLineaBase::Alcance->value)->first();
    $cronograma = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', TipoLineaBase::Cronograma->value)->first();
    $costo = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', TipoLineaBase::Costo->value)->first();

    expect($alcance?->version)->toBe(1)
        ->and($alcance?->vigente)->toBeFalse()
        ->and($alcance?->fecha_aprobacion)->toBeNull()
        ->and($alcance?->snapshot['elementos'] ?? [])->toHaveCount(1)
        ->and($cronograma?->snapshot['actividades'][0]['es_hito'] ?? null)->toBeTrue()
        ->and($costo?->montoTotal())->toBe(10000.5);

    get(route('proyectos.planificacion.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Módulo de autenticación')
        ->assertSeeText('Entrega del acta')
        ->assertSeeText('Hito')
        ->assertSeeText('Desarrollo backend')
        ->assertSeeText('10,000.50');

    delete(route('proyectos.planificacion.costo.destroy', [$proyecto, 1]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    expect($costo?->fresh()?->montoTotal())->toBe(8500.5);
});

it('valida fechas del cronograma y montos de costo en español', function () {
    [$proyecto, $gerente] = crearProyectoParaLineasBase();

    actingAs($gerente);
    post(route('proyectos.planificacion.cronograma.store', $proyecto), [
        'nombre' => 'Fase 1',
        'inicio' => '2026-12-20',
        'fin' => '2026-12-10',
    ])->assertSessionHasErrors(['fin']);

    post(route('proyectos.planificacion.costo.store', $proyecto), [
        'concepto' => '',
        'monto' => -10,
    ])->assertSessionHasErrors(['concepto', 'monto']);
});

it('aprueba las tres líneas base como Aprobador, audita, marca el entregable e impide editarlas después', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoParaLineasBase([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);
    $servicio = app(PlanificacionDelProyecto::class);

    $servicio->agregarElementoAlcance($gerente, $proyecto, ['nombre' => 'EDT 1', 'tipo' => 'entregable', 'prioridad' => 1]);
    $servicio->agregarActividadCronograma($gerente, $proyecto, ['nombre' => 'Inicio', 'inicio' => '2026-12-10', 'fin' => '2026-12-20', 'es_hito' => false]);
    $servicio->agregarPartidaCosto($gerente, $proyecto, ['concepto' => 'Equipo', 'monto' => 12000.0]);

    // Gerente y Miembro no pueden aprobar líneas base.
    $miembro = Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario;
    actingAs($gerente);
    post(route('proyectos.planificacion.lineas-base.aprobar', $proyecto))->assertForbidden();
    actingAs($miembro);
    post(route('proyectos.planificacion.lineas-base.aprobar', $proyecto))->assertForbidden();

    expect(fn () => $servicio->aprobarTodasLasLineasBase($gerente, $proyecto))
        ->toThrow(AuthorizationException::class);

    // El Aprobador las aprueba.
    actingAs($aprobador);
    post(route('proyectos.planificacion.lineas-base.aprobar', $proyecto))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    foreach (TipoLineaBase::cases() as $tipo) {
        $vigente = LineaBase::vigenteDe($proyecto->id, $tipo);
        expect($vigente)->not->toBeNull()
            ->and($vigente?->vigente)->toBeTrue()
            ->and($vigente?->fecha_aprobacion)->not->toBeNull();
    }

    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))
        ->not->toContain('lineas-base-aprobadas')
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AprobacionLineaBase->value)->count())->toBe(3);

    // Tras aprobarse, no se pueden editar directamente (principio III).
    expect(fn () => $servicio->agregarElementoAlcance($gerente, $proyecto, ['nombre' => 'Otro', 'tipo' => 'entregable', 'prioridad' => 2]))
        ->toThrow(ValidationException::class);
    expect(fn () => $servicio->quitarPartidaCosto($gerente, $proyecto, 0))
        ->toThrow(ValidationException::class);

    actingAs($gerente);
    post(route('proyectos.planificacion.alcance.store', $proyecto), [
        'nombre' => 'Cambio no autorizado',
        'tipo' => 'paquete',
        'prioridad' => 2,
    ])->assertSessionHasErrors(['linea_base']);
});

it('impide aprobar líneas base si falta alguna por proponer', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoParaLineasBase();
    $servicio = app(PlanificacionDelProyecto::class);

    $servicio->agregarElementoAlcance($gerente, $proyecto, ['nombre' => 'EDT 1', 'tipo' => 'entregable', 'prioridad' => 1]);

    expect(fn () => $servicio->aprobarTodasLasLineasBase($aprobador, $proyecto))
        ->toThrow(ValidationException::class);
});

it('permite aprobar una línea base individual y quitar ítems de alcance y cronograma antes de aprobar', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoParaLineasBase([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);
    $servicio = app(PlanificacionDelProyecto::class);

    $servicio->agregarElementoAlcance($gerente, $proyecto, ['nombre' => 'A1', 'tipo' => 'paquete', 'prioridad' => 1]);
    $servicio->agregarElementoAlcance($gerente, $proyecto, ['nombre' => 'A2', 'tipo' => 'paquete', 'prioridad' => 2]);
    actingAs($gerente);
    delete(route('proyectos.planificacion.alcance.destroy', [$proyecto, 1]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $servicio->agregarActividadCronograma($gerente, $proyecto, ['nombre' => 'C1', 'inicio' => '2026-12-10', 'fin' => '2026-12-12', 'es_hito' => false]);
    $servicio->agregarActividadCronograma($gerente, $proyecto, ['nombre' => 'C2', 'inicio' => '2026-12-13', 'fin' => '2026-12-14', 'es_hito' => false]);
    delete(route('proyectos.planificacion.cronograma.destroy', [$proyecto, 0]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $servicio->agregarPartidaCosto($gerente, $proyecto, ['concepto' => 'P1', 'monto' => 5000.0]);

    actingAs($aprobador);
    post(route('proyectos.planificacion.linea-base.aprobar', [$proyecto, TipoLineaBase::Alcance->value]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    expect(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Alcance))->not->toBeNull()
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toContain('lineas-base-aprobadas');

    post(route('proyectos.planificacion.linea-base.aprobar', [$proyecto, TipoLineaBase::Cronograma->value]))->assertRedirect();
    post(route('proyectos.planificacion.linea-base.aprobar', [$proyecto, TipoLineaBase::Costo->value]))->assertRedirect();

    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->not->toContain('lineas-base-aprobadas');
});
