<?php

use App\Services\ComprobadorDeEstado;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;

it('indica la base de datos disponible cuando MongoDB responde', function () {
    $estado = app(ComprobadorDeEstado::class)->comprobar();

    expect($estado->baseDeDatosDisponible)->toBeTrue();
});

it('indica la base de datos no disponible y lo registra en el log cuando MongoDB no responde', function () {
    $log = Log::spy();
    simularMongoDbCaido();

    $estado = app(ComprobadorDeEstado::class)->comprobar();

    expect($estado->baseDeDatosDisponible)->toBeFalse();
    $log->shouldHaveReceived('warning')->once();
});

it('falla de forma explícita si la conexión mongodb no usa el driver de MongoDB', function () {
    /** @var DatabaseManager&MockInterface $basesDeDatos */
    $basesDeDatos = Mockery::mock(DatabaseManager::class);
    $basesDeDatos->shouldReceive('connection')->with('mongodb')->andReturn(Mockery::mock(Connection::class));

    (new ComprobadorDeEstado($basesDeDatos))->comprobar();
})->throws(LogicException::class, 'no usa el driver de MongoDB');

it('comprueba la base de datos en cada llamada, sin recordar la anterior', function () {
    $comprobador = app(ComprobadorDeEstado::class);

    expect($comprobador->comprobar()->baseDeDatosDisponible)->toBeTrue();

    simularMongoDbCaido();

    expect($comprobador->comprobar()->baseDeDatosDisponible)->toBeFalse();
});
