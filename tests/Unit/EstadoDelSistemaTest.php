<?php

use App\Services\EstadoDelSistema;
use Carbon\CarbonImmutable;

it('funciona todo y responde 200 cuando la base de datos está disponible', function () {
    $estado = new EstadoDelSistema(
        baseDeDatosDisponible: true,
        comprobadoEn: CarbonImmutable::parse('2026-12-07 10:00:00'),
    );

    expect($estado->funcionaTodo())->toBeTrue()
        ->and($estado->codigoHttp())->toBe(200);
});

it('no funciona todo y responde 503 cuando la base de datos no está disponible', function () {
    $estado = new EstadoDelSistema(
        baseDeDatosDisponible: false,
        comprobadoEn: CarbonImmutable::parse('2026-12-07 10:00:00'),
    );

    expect($estado->funcionaTodo())->toBeFalse()
        ->and($estado->codigoHttp())->toBe(503);
});

it('conserva el momento de la comprobación', function () {
    $momento = CarbonImmutable::parse('2026-12-07 10:30:15');

    $estado = new EstadoDelSistema(baseDeDatosDisponible: true, comprobadoEn: $momento);

    expect($estado->comprobadoEn->equalTo($momento))->toBeTrue();
});
