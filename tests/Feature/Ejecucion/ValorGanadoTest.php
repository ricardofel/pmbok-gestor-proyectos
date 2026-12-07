<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoTarea;
use App\Enums\Fase;
use App\Enums\Semaforo;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\ValorGanado;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Presupuesto de 1000 y dos actividades de 10 días: una terminada y otra sin empezar,
 * más un hito que no cuenta. A hoy, el avance planificado es del 50 %.
 */
function conLineasBaseDeValorGanado(Proyecto $proyecto): void
{
    $hoy = CarbonImmutable::today();
    LineaBase::factory()->for($proyecto)->costo([600.0, 400.0])->aprobada()->create();
    LineaBase::factory()->for($proyecto)->aprobada()->create(['tipo' => TipoLineaBase::Cronograma, 'snapshot' => ['actividades' => [
        ['nombre' => 'Análisis', 'inicio' => $hoy->subDays(20)->toDateString(), 'fin' => $hoy->subDays(11)->toDateString(), 'es_hito' => false],
        ['nombre' => 'Hito de revisión', 'inicio' => $hoy->subDays(5)->toDateString(), 'fin' => $hoy->subDays(5)->toDateString(), 'es_hito' => true],
        ['nombre' => 'Construcción', 'inicio' => $hoy->addDay()->toDateString(), 'fin' => $hoy->addDays(10)->toDateString(), 'es_hito' => false],
    ]]]);
}

/**
 * Tareas con un avance medio del 40 % y 500 de costo real hasta hoy.
 */
function conTrabajoRegistrado(Proyecto $proyecto): void
{
    $tarea = Tarea::factory()->for($proyecto)->estado(EstadoTarea::EnCurso, 20)->create();
    Tarea::factory()->for($proyecto)->estado(EstadoTarea::EnCurso, 60)->create();
    RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $tarea->id, 'costo' => 300.0]);
    RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $tarea->id, 'costo' => 200.0, 'fecha' => CarbonImmutable::today()->subDays(3)->toDateString()]);
    RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $tarea->id, 'costo' => 999.0, 'fecha' => CarbonImmutable::tomorrow()->toDateString()]);
}

it('calcula BAC, PV, EV y AC con el caso de la historia 2 (FR-006, SC-001)', function () {
    [$proyecto] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    conLineasBaseDeValorGanado($proyecto);
    conTrabajoRegistrado($proyecto);

    $valores = app(ValorGanado::class)->calcular($proyecto, CarbonImmutable::today());

    expect($valores['bac'])->toEqualWithDelta(1000.0, 0.001)
        ->and($valores['pv'])->toEqualWithDelta(500.0, 0.001)
        ->and($valores['ev'])->toEqualWithDelta(400.0, 0.001)
        ->and($valores['ac'])->toEqualWithDelta(500.0, 0.001);
});

it('una actividad en marcha cuenta por los días transcurridos, incluido hoy (edge case)', function () {
    [$proyecto] = proyectoEnTrabajo();
    $hoy = CarbonImmutable::today();
    LineaBase::factory()->for($proyecto)->costo([1000.0])->aprobada()->create();
    LineaBase::factory()->for($proyecto)->aprobada()->create(['tipo' => TipoLineaBase::Cronograma, 'snapshot' => ['actividades' => [
        ['nombre' => 'Construcción', 'inicio' => $hoy->subDays(4)->toDateString(), 'fin' => $hoy->addDays(5)->toDateString(), 'es_hito' => false],
    ]]]);

    $valores = app(ValorGanado::class)->calcular($proyecto, $hoy);

    expect($valores['pv'])->toEqualWithDelta(500.0, 0.001)
        ->and($valores['ev'])->toBe(0.0)
        ->and($valores['ac'])->toBe(0.0);
});

it('sin línea base de costo o de cronograma aprobada no toma el corte (escenario 1)', function (?TipoLineaBase $tieneSolo) {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    match ($tieneSolo) {
        TipoLineaBase::Costo => LineaBase::factory()->for($proyecto)->costo()->aprobada()->create(),
        TipoLineaBase::Cronograma => LineaBase::factory()->for($proyecto)->cronograma()->aprobada()->create(),
        default => null,
    };

    expect(mensajeDeValidacion(fn () => app(ValorGanado::class)->tomarCorte($gerente, $proyecto)))
        ->toBe('Para medir el valor ganado hacen falta las líneas base de costo y de cronograma aprobadas.')
        ->and(CorteValorGanado::query()->count())->toBe(0);
})->with([
    'ninguna' => [null],
    'solo la de costo' => [TipoLineaBase::Costo],
    'solo el cronograma' => [TipoLineaBase::Cronograma],
]);

it('toma el corte de hoy, lo deja en la bitácora y completa el entregable de la fase (FR-006, FR-015)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    conLineasBaseDeValorGanado($proyecto);
    conTrabajoRegistrado($proyecto);

    $corte = app(ValorGanado::class)->tomarCorte($gerente, $proyecto);

    expect($corte->fresh()?->fecha_corte?->toDateString())->toBe(CarbonImmutable::today()->toDateString())
        ->and($corte->cpi())->toEqualWithDelta(0.8, 0.0001)
        ->and($corte->spi())->toEqualWithDelta(0.8, 0.0001)
        ->and($corte->eac())->toEqualWithDelta(1250.0, 0.001)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::CorteValorGanado->value)->count())->toBe(1)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toBe(['solicitudes-de-cambio-resueltas']);
});

it('hay como mucho un corte por día: el segundo actualiza el de hoy (escenario 2)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    conLineasBaseDeValorGanado($proyecto);
    $valorGanado = app(ValorGanado::class);

    $valorGanado->tomarCorte($gerente, $proyecto);
    conTrabajoRegistrado($proyecto);
    $valorGanado->tomarCorte($gerente, $proyecto);

    expect(CorteValorGanado::query()->count())->toBe(1)
        ->and(CorteValorGanado::query()->value('ac'))->toEqualWithDelta(500.0, 0.001);
});

it('pinta el CPI y el SPI con su semáforo (escenario 3, FR-007)', function (?float $indice, ?Semaforo $esperado) {
    expect(app(ValorGanado::class)->semaforo($indice))->toBe($esperado);
})->with([
    'en meta' => [0.97, Semaforo::Verde],
    'justo en 0,95' => [0.95, Semaforo::Verde],
    'en riesgo' => [0.92, Semaforo::Amarillo],
    'justo en 0,90' => [0.90, Semaforo::Amarillo],
    'fuera de meta' => [0.85, Semaforo::Rojo],
    'sin datos' => [null, null],
]);

it('el gerente toma el corte desde la pantalla y la pantalla lo muestra con su semáforo', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    conLineasBaseDeValorGanado($proyecto);
    conTrabajoRegistrado($proyecto);
    actingAs($gerente);

    post(route('proyectos.cortes.store', $proyecto))
        ->assertRedirect(route('proyectos.seguimiento', $proyecto))
        ->assertSessionHas('exito');

    get(route('proyectos.seguimiento', $proyecto))
        ->assertOk()
        ->assertSeeInOrder(['CPI', '0,80', 'Fuera de meta'])
        ->assertSee('1.250,00');
});

it('un corte sin costo real muestra el CPI y el EAC como sin datos (escenario 4)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    CorteValorGanado::factory()->for($proyecto)->create(['bac' => 1000.0, 'pv' => 100.0, 'ev' => 50.0, 'ac' => 0.0]);
    actingAs($gerente);

    get(route('proyectos.seguimiento', $proyecto))
        ->assertOk()
        ->assertSeeInOrder(['CPI', 'Sin datos', 'SPI', '0,50']);
});

it('solo el gerente asignado toma cortes; el equipo y el Superadmin los ven (escenario 5, SC-003)', function () {
    [$proyecto, , $aprobador, $miembro] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    conLineasBaseDeValorGanado($proyecto);

    foreach ([$aprobador, $miembro, Usuario::factory()->superadmin()->create()] as $usuario) {
        actingAs($usuario);
        post(route('proyectos.cortes.store', $proyecto))->assertForbidden();
        get(route('proyectos.seguimiento', $proyecto))->assertOk()->assertDontSee('Tomar el corte de hoy');
    }

    actingAs(Usuario::factory()->create());
    get(route('proyectos.seguimiento', $proyecto))->assertForbidden();

    expect(CorteValorGanado::query()->count())->toBe(0);
});
