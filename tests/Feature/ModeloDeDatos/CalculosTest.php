<?php

use App\Enums\Severidad;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Riesgo;
use MongoDB\Driver\Exception\BulkWriteException;

it('la severidad es probabilidad por impacto y su nivel sale de la escala (FR-005)', function (int $probabilidad, int $impacto, int $severidad, Severidad $nivel) {
    $riesgo = Riesgo::factory()->conSeveridad($probabilidad, $impacto)->make();

    expect($riesgo->severidad())->toBe($severidad)
        ->and($riesgo->nivel())->toBe($nivel)
        ->and($riesgo->esAlto())->toBe($nivel === Severidad::Alta);
})->with([
    'mínima' => [1, 1, 1, Severidad::Baja],
    'baja en el límite' => [2, 2, 4, Severidad::Baja],
    'media desde 5' => [1, 5, 5, Severidad::Media],
    'media hasta 12' => [3, 4, 12, Severidad::Media],
    'alta desde 15' => [3, 5, 15, Severidad::Alta],
    'máxima' => [5, 5, 25, Severidad::Alta],
]);

it('el corte calcula los índices de valor ganado con un caso conocido (FR-006)', function () {
    $corte = CorteValorGanado::factory()->make(['bac' => 200.0, 'pv' => 90.0, 'ev' => 80.0, 'ac' => 100.0]);

    expect($corte->cv())->toEqualWithDelta(-20.0, 0.0001)
        ->and($corte->sv())->toEqualWithDelta(-10.0, 0.0001)
        ->and($corte->cpi())->toEqualWithDelta(0.8, 0.0001)
        ->and($corte->spi())->toEqualWithDelta(0.8889, 0.0001)
        ->and($corte->eac())->toEqualWithDelta(250.0, 0.0001)
        ->and($corte->etc())->toEqualWithDelta(150.0, 0.0001)
        ->and($corte->vac())->toEqualWithDelta(-50.0, 0.0001);
});

it('un proyecto que va mejor que lo planificado tiene índices mayores que 1', function () {
    $corte = CorteValorGanado::factory()->make(['bac' => 1000.0, 'pv' => 400.0, 'ev' => 500.0, 'ac' => 400.0]);

    expect($corte->cpi())->toEqualWithDelta(1.25, 0.0001)
        ->and($corte->spi())->toEqualWithDelta(1.25, 0.0001)
        ->and($corte->eac())->toEqualWithDelta(800.0, 0.0001)
        ->and($corte->vac())->toEqualWithDelta(200.0, 0.0001);
});

it('sin costo real el CPI y lo que depende de él quedan sin valor, sin error (FR-006)', function () {
    $corte = CorteValorGanado::factory()->make(['bac' => 200.0, 'pv' => 50.0, 'ev' => 40.0, 'ac' => 0.0]);

    expect($corte->cpi())->toBeNull()
        ->and($corte->eac())->toBeNull()
        ->and($corte->etc())->toBeNull()
        ->and($corte->vac())->toBeNull()
        ->and($corte->cv())->toEqualWithDelta(40.0, 0.0001)
        ->and($corte->spi())->toEqualWithDelta(0.8, 0.0001);
});

it('sin valor ganado el CPI es 0 y el EAC queda sin valor, sin error', function () {
    $corte = CorteValorGanado::factory()->make(['bac' => 200.0, 'pv' => 50.0, 'ev' => 0.0, 'ac' => 30.0]);

    expect($corte->cpi())->toEqualWithDelta(0.0, 0.0001)
        ->and($corte->eac())->toBeNull()
        ->and($corte->etc())->toBeNull()
        ->and($corte->vac())->toBeNull();
});

it('sin valor planificado el SPI queda sin valor, sin error (FR-006)', function () {
    $corte = CorteValorGanado::factory()->make(['bac' => 200.0, 'pv' => 0.0, 'ev' => 0.0, 'ac' => 0.0]);

    expect($corte->spi())->toBeNull()
        ->and($corte->sv())->toEqualWithDelta(0.0, 0.0001);
});

it('un importe ausente en un divisor deja el índice sin valor, sin error', function () {
    $corte = CorteValorGanado::factory()->make(['ac' => null, 'pv' => null]);

    expect($corte->cpi())->toBeNull()
        ->and($corte->spi())->toBeNull()
        ->and($corte->eac())->toBeNull();
});

it('da la versión vigente de cada tipo y la suma de sus partidas (FR-007)', function () {
    $proyecto = Proyecto::factory()->create();
    LineaBase::factory()->for($proyecto)->costo([100.0, 50.0])->version(1, vigente: false)->create();
    $vigente = LineaBase::factory()->for($proyecto)->costo([120.0, 50.5, 9.5])->version(2, vigente: true)->create();
    LineaBase::factory()->for(Proyecto::factory())->costo([999.0])->version(3, vigente: true)->create();

    $encontrada = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo);

    expect($encontrada?->is($vigente))->toBeTrue()
        ->and($encontrada?->montoTotal())->toEqualWithDelta(180.0, 0.0001)
        ->and(LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Cronograma))->toBeNull();
});

it('una línea base que no es de costo suma 0 (edge case)', function () {
    $alcance = LineaBase::factory()->alcance()->make();

    expect($alcance->montoTotal())->toBe(0.0);
});

it('no admite dos versiones iguales de la misma línea base (FR-002)', function () {
    $proyecto = Proyecto::factory()->create();
    LineaBase::factory()->for($proyecto)->costo([10.0])->version(1, vigente: true)->create();

    LineaBase::factory()->for($proyecto)->costo([20.0])->version(1, vigente: false)->create();
})->throws(BulkWriteException::class);
