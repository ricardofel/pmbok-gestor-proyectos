<?php

use App\Enums\EstadoEntregable;
use App\Enums\EstadoIncidente;
use App\Enums\EstadoRiesgo;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\EstadoTarea;
use App\Enums\Fase;
use App\Enums\PrioridadIncidente;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\Entregable;
use App\Models\Incidente;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Models\Tarea;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

it('cada relación del proyecto devuelve solo sus datos (FR-004)', function (string $relacion, string $modelo) {
    $proyecto = Proyecto::factory()->create();
    $otro = Proyecto::factory()->create();
    $modelo::factory()->for($proyecto)->create();
    $modelo::factory()->for($proyecto)->create();
    $modelo::factory()->for($otro)->create();

    $suyos = $proyecto->{$relacion}()->get();

    expect($suyos)->toHaveCount(2)
        ->and($suyos->pluck('proyecto_id')->unique()->all())->toBe([$proyecto->id])
        ->and($suyos->first()->proyecto->is($proyecto))->toBeTrue();
})->with([
    'líneas base' => ['lineasBase', LineaBase::class],
    'tareas' => ['tareas', Tarea::class],
    'registros de horas' => ['registrosHoras', RegistroHoras::class],
    'incidentes' => ['incidentes', Incidente::class],
    'entregables' => ['entregables', Entregable::class],
    'solicitudes de cambio' => ['solicitudesCambio', SolicitudCambio::class],
    'riesgos' => ['riesgos', Riesgo::class],
    'lecciones' => ['lecciones', LeccionAprendida::class],
    'cortes de valor ganado' => ['cortesValorGanado', CorteValorGanado::class],
]);

it('los valores cerrados se leen como enumerados (FR-003)', function (string $modelo, string $campo, string $enumerado) {
    $guardado = $modelo::factory()->create()->fresh();

    expect($guardado->{$campo})->toBeInstanceOf($enumerado);
})->with([
    [LineaBase::class, 'tipo', TipoLineaBase::class],
    [Tarea::class, 'estado', EstadoTarea::class],
    [Incidente::class, 'estado', EstadoIncidente::class],
    [Incidente::class, 'prioridad', PrioridadIncidente::class],
    [Entregable::class, 'estado', EstadoEntregable::class],
    [SolicitudCambio::class, 'estado', EstadoSolicitudCambio::class],
    [SolicitudCambio::class, 'tipo_linea_base', TipoLineaBase::class],
    [Riesgo::class, 'estado', EstadoRiesgo::class],
    [LeccionAprendida::class, 'fase', Fase::class],
]);

it('las fechas de las colecciones propias se leen como fechas (research R2)', function (string $modelo, string $campo) {
    $guardado = $modelo::factory()->create()->fresh();

    expect($guardado->{$campo})->toBeInstanceOf(CarbonInterface::class);
})->with([
    [RegistroHoras::class, 'fecha'],
    [LeccionAprendida::class, 'fecha'],
    [CorteValorGanado::class, 'fecha_corte'],
    [SolicitudCambio::class, 'fecha'],
]);

it('las fechas sin hora se leen como el mismo día en la zona de la aplicación (research R2)', function () {
    $hoy = CarbonImmutable::today()->toDateString();

    expect(RegistroHoras::factory()->create()->fresh()->fecha->toDateString())->toBe($hoy)
        ->and(LeccionAprendida::factory()->create()->fresh()->fecha->toDateString())->toBe($hoy)
        ->and(CorteValorGanado::factory()->create()->fresh()->fecha_corte->toDateString())->toBe($hoy)
        ->and(RegistroHoras::factory()->create(['fecha' => $hoy])->fresh()->fecha->toDateString())->toBe($hoy);
});

it('la fábrica numera las versiones de una línea base de una en una (FR-008)', function () {
    $proyecto = Proyecto::factory()->create();
    LineaBase::factory()->for($proyecto)->costo()->create();
    LineaBase::factory()->for($proyecto)->costo()->create();
    LineaBase::factory()->for($proyecto)->cronograma()->create();

    expect($proyecto->lineasBase()->where('tipo', 'costo')->orderBy('version')->pluck('version')->all())->toBe([1, 2])
        ->and($proyecto->lineasBase()->where('tipo', 'cronograma')->value('version'))->toBe(1);
});

it('una tarea conoce a su responsable y sus horas, y cada registro su tarea y su autor', function () {
    $responsable = Usuario::factory()->create();
    $tarea = Tarea::factory()->create(['responsable_id' => $responsable->id]);
    $registro = RegistroHoras::factory()->for($tarea)->create(['proyecto_id' => $tarea->proyecto_id]);

    expect($tarea->responsable?->is($responsable))->toBeTrue()
        ->and($tarea->registrosHoras()->pluck('id')->all())->toBe([$registro->id])
        ->and($registro->tarea->is($tarea))->toBeTrue()
        ->and($registro->usuario)->toBeInstanceOf(Usuario::class);
});

it('las fábricas crean datos válidos por defecto (FR-008)', function () {
    $tarea = Tarea::factory()->create();
    $riesgo = Riesgo::factory()->create();
    $linea = LineaBase::factory()->create();

    expect($tarea->estado)->toBe(EstadoTarea::PorHacer)
        ->and($tarea->avance)->toBe(0)
        ->and($riesgo->probabilidad)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5)
        ->and($riesgo->impacto)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5)
        ->and($riesgo->estado)->toBe(EstadoRiesgo::Abierto)
        ->and($linea->version)->toBe(1)
        ->and($linea->vigente)->toBeFalse()
        ->and($linea->fecha_aprobacion)->toBeNull();
});

it('los estados de las fábricas dejan los datos coherentes (FR-008)', function () {
    $tarea = Tarea::factory()->estado(EstadoTarea::EnCurso, 40)->create();
    $cerrado = Riesgo::factory()->cerrado()->create();
    $resuelto = Incidente::factory()->resuelto()->create();
    $aceptado = Entregable::factory()->estado(EstadoEntregable::Aceptado)->create();
    $rechazado = Entregable::factory()->estado(EstadoEntregable::Rechazado)->create();
    $aprobada = SolicitudCambio::factory()->aprobada()->create();
    $rechazada = SolicitudCambio::factory()->rechazada()->create();
    $vigente = LineaBase::factory()->cronograma()->aprobada()->create();

    expect($tarea->estado)->toBe(EstadoTarea::EnCurso)
        ->and($tarea->avance)->toBe(40)
        ->and($cerrado->estado)->toBe(EstadoRiesgo::Cerrado)
        ->and($resuelto->estado)->toBe(EstadoIncidente::Resuelto)
        ->and($resuelto->resolucion)->not->toBeNull()
        ->and($resuelto->fecha_resolucion)->not->toBeNull()
        ->and($aceptado->evidencias)->toHaveCount(1)
        ->and($aceptado->evidencias[0]['aceptado'])->toBeTrue()
        ->and($rechazado->evidencias[0]['aceptado'])->toBeFalse()
        ->and($rechazado->evidencias[0]['motivo'])->not->toBeNull()
        ->and($aprobada->estado)->toBe(EstadoSolicitudCambio::Aprobada)
        ->and($aprobada->resuelta_por)->not->toBeNull()
        ->and($rechazada->estado)->toBe(EstadoSolicitudCambio::Rechazada)
        ->and($rechazada->motivo_rechazo)->not->toBeNull()
        ->and($vigente->tipo)->toBe(TipoLineaBase::Cronograma)
        ->and($vigente->vigente)->toBeTrue()
        ->and($vigente->fecha_aprobacion)->not->toBeNull()
        ->and($vigente->snapshot['actividades'])->not->toBeEmpty();
});
