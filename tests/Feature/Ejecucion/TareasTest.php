<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoTarea;
use App\Enums\Fase;
use App\Models\RegistroAuditoria;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Tareas;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\post;

it('crea una tarea por hacer con avance 0 y la deja en la bitácora (FR-003)', function () {
    [$proyecto, $gerente, , $miembro] = proyectoEnTrabajo();

    $tarea = app(Tareas::class)->crear($gerente, $proyecto, [
        'titulo' => 'Diseñar la base de datos',
        'responsable_id' => $miembro->id,
        'fecha_inicio' => '2026-12-01',
        'fecha_fin' => '2026-12-10',
    ]);

    expect($tarea->fresh()?->only(['estado', 'avance', 'responsable_id', 'proyecto_id']))
        ->toBe(['estado' => EstadoTarea::PorHacer, 'avance' => 0, 'responsable_id' => $miembro->id, 'proyecto_id' => $proyecto->id])
        ->and($tarea->fecha_fin?->toDateString())->toBe('2026-12-10')
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AltaTarea->value)->value('entidad_id'))->toBe($tarea->id);
});

it('admite como responsable al gerente, pero no a alguien de fuera del equipo (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $tareas = app(Tareas::class);

    expect($tareas->crear($gerente, $proyecto, ['titulo' => 'Propia', 'responsable_id' => $gerente->id])->responsable_id)->toBe($gerente->id)
        ->and(mensajeDeValidacion(fn () => $tareas->crear($gerente, $proyecto, ['titulo' => 'Ajena', 'responsable_id' => Usuario::factory()->create()->id])))
        ->toBe('Elige a una persona del equipo del proyecto.')
        ->and(Tarea::query()->count())->toBe(1);
});

it('al mover una tarea fija su avance según la columna (FR-004)', function (EstadoTarea $estado, ?int $avance, int $esperado) {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $tarea = Tarea::factory()->for($proyecto)->estado(EstadoTarea::EnCurso, 60)->create();

    app(Tareas::class)->mover($gerente, $proyecto, $tarea, $estado, $avance);

    expect($tarea->fresh()?->only(['estado', 'avance']))->toBe(['estado' => $estado, 'avance' => $esperado])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::MovimientoTarea->value)->first()?->valor_anterior)
        ->toBe(['estado' => 'en_curso', 'avance' => 60]);
})->with([
    'hecha' => [EstadoTarea::Hecha, null, 100],
    'por hacer' => [EstadoTarea::PorHacer, 50, 0],
    'en curso con avance' => [EstadoTarea::EnCurso, 40, 40],
    'en curso sin avance' => [EstadoTarea::EnCurso, null, 60],
]);

it('una tarea en curso no llega al 100 %: al volver de «hecha» queda en 99 y desde la pantalla no admite 100', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $tarea = Tarea::factory()->for($proyecto)->estado(EstadoTarea::Hecha, 100)->create();

    app(Tareas::class)->mover($gerente, $proyecto, $tarea, EstadoTarea::EnCurso, null);
    expect($tarea->fresh()?->only(['estado', 'avance']))->toBe(['estado' => EstadoTarea::EnCurso, 'avance' => 99]);

    actingAs($gerente);
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.mover', [$proyecto, $tarea]), ['estado' => 'en_curso', 'avance' => 100])
        ->assertSessionHasErrors(['avance' => 'Una tarea en curso va del 0 al 99 %: al terminarla, muévela a «hecha».']);
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.mover', [$proyecto, $tarea]), ['estado' => 'hecha', 'avance' => 100])
        ->assertSessionHasNoErrors();
});

it('registra horas a nombre de quien las registra y completa el entregable de la fase (FR-005, FR-015)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $tarea = Tarea::factory()->for($proyecto)->create();

    $registro = app(Tareas::class)->registrarHoras($gerente, $proyecto, $tarea, ['fecha' => '2026-12-05', 'horas' => 4.0, 'costo' => 100.0]);

    expect($registro->fresh()?->only(['usuario_id', 'tarea_id', 'horas', 'costo']))
        ->toBe(['usuario_id' => $gerente->id, 'tarea_id' => $tarea->id, 'horas' => 4.0, 'costo' => 100.0])
        ->and($registro->fecha->toDateString())->toBe('2026-12-05')
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toBe(['entregables-presentados-al-cliente'])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::RegistroHoras->value)->count())->toBe(1);
});

it('el tablero agrupa las tareas por columna y suma las horas y el costo real', function () {
    [$proyecto] = proyectoEnTrabajo();
    $hecha = Tarea::factory()->for($proyecto)->estado(EstadoTarea::Hecha, 100)->create();
    Tarea::factory()->for($proyecto)->estado(EstadoTarea::EnCurso, 30)->create();
    RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $hecha->id, 'horas' => 3.0, 'costo' => 75.0]);
    RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $hecha->id, 'horas' => 1.5, 'costo' => 25.0]);
    RegistroHoras::factory()->create(['costo' => 999.0]);

    $tablero = app(Tareas::class)->tablero($proyecto);

    expect(array_map('count', $tablero['columnas']))->toBe(['por_hacer' => 0, 'en_curso' => 1, 'hecha' => 1])
        ->and($tablero['horas'][$hecha->id])->toEqualWithDelta(4.5, 0.001)
        ->and($tablero['costos'][$hecha->id])->toEqualWithDelta(100.0, 0.001)
        ->and($tablero['costo_real'])->toEqualWithDelta(100.0, 0.001);
});

it('el gerente crea, mueve y registra horas desde la pantalla', function () {
    [$proyecto, $gerente, , $miembro] = proyectoEnTrabajo();
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.store', $proyecto), ['titulo' => 'Maquetar', 'responsable_id' => $miembro->id])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto))
        ->assertSessionHas('exito');
    $tarea = Tarea::query()->sole();

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.mover', [$proyecto, $tarea]), ['estado' => 'en_curso', 'avance' => 40])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto));
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.horas', [$proyecto, $tarea]), ['fecha' => CarbonImmutable::today()->toDateString(), 'horas' => 4, 'costo' => 100])
        ->assertRedirect(route('proyectos.ejecucion', $proyecto));

    expect($tarea->fresh()?->only(['estado', 'avance']))->toBe(['estado' => EstadoTarea::EnCurso, 'avance' => 40])
        ->and(RegistroHoras::query()->sum('costo'))->toEqualWithDelta(100.0, 0.001);
});

it('rechaza una tarea sin título o con el fin antes del inicio (escenario 1)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.store', $proyecto), ['titulo' => '', 'fecha_inicio' => '2026-12-10', 'fecha_fin' => '2026-12-01'])
        ->assertSessionHasErrors(['titulo', 'fecha_fin']);

    expect(Tarea::query()->count())->toBe(0);
});

it('rechaza horas o costos negativos y fechas futuras (escenario 3)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $tarea = Tarea::factory()->for($proyecto)->create();
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.horas', [$proyecto, $tarea]), ['fecha' => CarbonImmutable::tomorrow()->toDateString(), 'horas' => -1, 'costo' => -5])
        ->assertSessionHasErrors(['fecha', 'horas', 'costo']);
    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.horas', [$proyecto, $tarea]), ['fecha' => CarbonImmutable::today()->toDateString(), 'horas' => 25, 'costo' => 0])
        ->assertSessionHasErrors(['horas']);

    expect(RegistroHoras::query()->count())->toBe(0);
});

it('no deja crear tareas fuera de la Ejecución y del Seguimiento (escenario 4)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::Planificacion);
    actingAs($gerente);

    from(route('proyectos.ejecucion', $proyecto))
        ->post(route('proyectos.tareas.store', $proyecto), ['titulo' => 'Antes de tiempo'])
        ->assertSessionHasErrors(['accion' => 'Esto es trabajo de la Ejecución y del Seguimiento y control, y el proyecto está en Planificación.']);

    expect(Tarea::query()->count())->toBe(0);
});

it('solo el gerente asignado cambia las tareas (escenario 5, SC-003)', function (string $quien) {
    [$proyecto, , $aprobador, $miembro] = proyectoEnTrabajo();
    $tarea = Tarea::factory()->for($proyecto)->create();
    $usuario = match ($quien) {
        'aprobador' => $aprobador,
        'miembro' => $miembro,
        'otro gerente' => proyectoEnTrabajo()[1],
        'superadmin' => Usuario::factory()->superadmin()->create(),
        default => throw new InvalidArgumentException("Caso desconocido: {$quien}"),
    };
    actingAs($usuario);

    post(route('proyectos.tareas.store', $proyecto), ['titulo' => 'No'])->assertForbidden();
    post(route('proyectos.tareas.mover', [$proyecto, $tarea]), ['estado' => 'hecha'])->assertForbidden();
    post(route('proyectos.tareas.horas', [$proyecto, $tarea]), ['fecha' => '2026-12-01', 'horas' => 1, 'costo' => 1])->assertForbidden();

    expect(Tarea::query()->count())->toBe(1)->and($tarea->fresh()?->estado)->toBe(EstadoTarea::PorHacer);
})->with(['aprobador', 'miembro', 'otro gerente', 'superadmin']);

it('una tarea de otro proyecto en la dirección da 404 (edge case)', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo();
    $ajena = Tarea::factory()->create();
    actingAs($gerente);

    post(route('proyectos.tareas.mover', [$proyecto, $ajena]), ['estado' => 'hecha'])->assertNotFound();
    post(route('proyectos.tareas.horas', [$proyecto, $ajena]), ['fecha' => '2026-12-01', 'horas' => 1, 'costo' => 1])->assertNotFound();
});
