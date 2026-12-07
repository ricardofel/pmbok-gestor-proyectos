<?php

use App\Enums\AccionAuditoria;
use App\Enums\EnfoqueDesarrollo;
use App\Enums\EstadoRiesgo;
use App\Enums\Fase;
use App\Enums\ResponsabilidadRaci;
use App\Enums\Severidad;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Models\Usuario;
use App\Services\PlanificacionDelProyecto;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * @param  array<string, bool>  $entregables
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario}
 */
function crearProyectoEnPlanificacion(array $entregables = ['Plan del proyecto' => false]): array
{
    $proyecto = Proyecto::factory()->enFase(Fase::Planificacion, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador];
}

it('muestra la pantalla de Planificación según permisos y estado de fase', function () {
    [$proyecto, $gerente] = crearProyectoEnPlanificacion([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);
    $ajeno = Usuario::factory()->gerente()->create();

    actingAs($gerente);
    get(route('proyectos.planificacion.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Planificación')
        ->assertSeeText('Plan del proyecto')
        ->assertSeeText('Matriz RACI')
        ->assertSeeText('Registro de riesgos');

    actingAs($ajeno);
    get(route('proyectos.planificacion.show', $proyecto))->assertForbidden();

    $enInicio = Proyecto::factory()->enFase(Fase::Inicio)->create();
    actingAs($enInicio->gerente);
    get(route('proyectos.planificacion.show', $enInicio))
        ->assertOk()
        ->assertSeeText('El proyecto aún se encuentra en la fase Inicio');
});

it('guarda enfoque, plan de comunicaciones y criterios de calidad y completa plan-del-proyecto', function () {
    [$proyecto, $gerente] = crearProyectoEnPlanificacion([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);

    actingAs($gerente);
    put(route('proyectos.planificacion.plan.guardar', $proyecto), [
        'enfoque' => EnfoqueDesarrollo::Hibrido->value,
        'plan_comunicaciones' => 'Reuniones semanales con sponsor y equipo.',
        'criterios_calidad' => "Cobertura mínima del 80 %\nCero errores críticos en producción",
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $proyecto->refresh();
    $pendientes = array_column($proyecto->entregablesPendientes(), 'clave');

    expect($proyecto->plan['enfoque'] ?? null)->toBe(EnfoqueDesarrollo::Hibrido->value)
        ->and($proyecto->plan['criterios_calidad'] ?? [])->toBe([
            'Cobertura mínima del 80 %',
            'Cero errores críticos en producción',
        ])
        ->and($pendientes)->not->toContain('plan-del-proyecto')
        ->and(RegistroAuditoria::query()->where('entidad', 'plan')->where('accion', AccionAuditoria::Edicion->value)->count())->toBe(1);
});

it('agrega y quita asignaciones RACI y actualiza el entregable matriz-raci', function () {
    [$proyecto, $gerente] = crearProyectoEnPlanificacion([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);

    actingAs($gerente);
    post(route('proyectos.planificacion.raci.store', $proyecto), [
        'actividad' => 'Diseño de arquitectura',
        'persona' => 'Daniel Campoverde',
        'responsabilidad' => ResponsabilidadRaci::Responsable->value,
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $proyecto->refresh();
    expect($proyecto->plan['raci'] ?? [])->toHaveCount(1)
        ->and(array_column($proyecto->entregablesPendientes(), 'clave'))->not->toContain('matriz-raci');

    delete(route('proyectos.planificacion.raci.destroy', [$proyecto, 0]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $proyecto->refresh();
    expect($proyecto->plan['raci'] ?? [])->toBe([])
        ->and(array_column($proyecto->entregablesPendientes(), 'clave'))->toContain('matriz-raci')
        ->and(RegistroAuditoria::query()->where('entidad', 'raci')->count())->toBe(2);
});

it('registra, edita y quita riesgos con severidad automática y aislamiento por proyecto', function () {
    [$proyecto, $gerente] = crearProyectoEnPlanificacion([
        'Plan del proyecto' => false,
        'Registro de riesgos' => false,
        'Matriz RACI' => false,
        'Líneas base aprobadas' => false,
    ]);
    $otroProyecto = Proyecto::factory()->enFase(Fase::Planificacion)->create();
    $riesgoAjeno = Riesgo::factory()->for($otroProyecto)->create();

    actingAs($gerente);
    post(route('proyectos.planificacion.riesgos.store', $proyecto), [
        'descripcion' => 'Retraso en aprobación del cliente',
        'probabilidad' => 4,
        'impacto' => 5,
        'respuesta' => 'Agendar revisiones quincenales',
        'responsable' => 'Gerente de proyecto',
        'disparadores' => 'Dos días sin respuesta',
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    $riesgo = $proyecto->riesgos()->first();
    expect($riesgo)->not->toBeNull()
        ->and($riesgo?->severidad())->toBe(20)
        ->and($riesgo?->nivel())->toBe(Severidad::Alta)
        ->and($riesgo?->estado)->toBe(EstadoRiesgo::Abierto)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->not->toContain('registro-de-riesgos');

    get(route('proyectos.planificacion.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Retraso en aprobación del cliente')
        ->assertSeeText('20')
        ->assertSeeText('Alta');

    put(route('proyectos.planificacion.riesgos.update', [$proyecto, $riesgo]), [
        'descripcion' => 'Retraso en aprobación del cliente',
        'probabilidad' => 2,
        'impacto' => 2,
        'respuesta' => 'Mitigado con acta previa',
        'responsable' => 'Gerente de proyecto',
        'disparadores' => null,
    ])->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    expect($riesgo?->fresh()?->severidad())->toBe(4)
        ->and($riesgo?->fresh()?->nivel())->toBe(Severidad::Baja);

    // Un riesgo de otro proyecto en la URL da 404.
    put(route('proyectos.planificacion.riesgos.update', [$proyecto, $riesgoAjeno]), [
        'descripcion' => 'Intento',
        'probabilidad' => 1,
        'impacto' => 1,
        'respuesta' => 'Ninguna',
        'responsable' => 'Nadie',
    ])->assertNotFound();

    delete(route('proyectos.planificacion.riesgos.destroy', [$proyecto, $riesgo]))
        ->assertRedirect(route('proyectos.planificacion.show', $proyecto));

    expect($proyecto->riesgos()->count())->toBe(0)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toContain('registro-de-riesgos')
        ->and(RegistroAuditoria::query()->where('entidad', 'riesgo')->count())->toBe(3);
});

it('niega acciones de Planificación a quien no es el gerente asignado', function () {
    [$proyecto] = crearProyectoEnPlanificacion();
    $miembro = Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario;

    actingAs($miembro);
    put(route('proyectos.planificacion.plan.guardar', $proyecto), [
        'enfoque' => EnfoqueDesarrollo::Agil->value,
        'plan_comunicaciones' => 'Texto',
        'criterios_calidad' => 'Criterio',
    ])->assertForbidden();

    $enInicio = Proyecto::factory()->enFase(Fase::Inicio)->create();
    expect(fn () => app(PlanificacionDelProyecto::class)->guardarPlan($enInicio->gerente, $enInicio, [
        'enfoque' => EnfoqueDesarrollo::Agil->value,
        'plan_comunicaciones' => 'Texto',
        'criterios_calidad' => ['Criterio'],
    ]))->toThrow(ValidationException::class);
});
