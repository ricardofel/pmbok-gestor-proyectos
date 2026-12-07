<?php

use App\Enums\TipoLineaBase;
use App\Services\ContenidoDeLineaBase;

it('convierte el texto de cada tipo en su snapshot y al revés (FR-008, research R4)', function (TipoLineaBase $tipo, string $texto, array $snapshot) {
    $contenido = app(ContenidoDeLineaBase::class);

    expect($contenido->desdeTexto($tipo, $texto))->toBe($snapshot)
        ->and($contenido->desdeTexto($tipo, $contenido->aTexto($tipo, $snapshot)))->toBe($snapshot);
})->with([
    'alcance' => [TipoLineaBase::Alcance, "Módulo de usuarios; paquete de trabajo; 1\n\n  Informes ; entregable ; 2  ", ['elementos' => [
        ['nombre' => 'Módulo de usuarios', 'tipo' => 'paquete de trabajo', 'prioridad' => 1],
        ['nombre' => 'Informes', 'tipo' => 'entregable', 'prioridad' => 2],
    ]]],
    'cronograma' => [TipoLineaBase::Cronograma, "Análisis; 2026-12-01; 2026-12-10; no\nEntrega; 2026-12-15; 2026-12-15; Sí", ['actividades' => [
        ['nombre' => 'Análisis', 'inicio' => '2026-12-01', 'fin' => '2026-12-10', 'es_hito' => false],
        ['nombre' => 'Entrega', 'inicio' => '2026-12-15', 'fin' => '2026-12-15', 'es_hito' => true],
    ]]],
    'costo' => [TipoLineaBase::Costo, "Desarrollo; 1200\nServidores; 350,50", ['partidas' => [
        ['concepto' => 'Desarrollo', 'monto' => 1200.0],
        ['concepto' => 'Servidores', 'monto' => 350.5],
    ]]],
]);

it('dice en qué línea está el error y cuál es el formato (FR-008)', function (TipoLineaBase $tipo, string $texto, string $mensaje) {
    expect(mensajeDeValidacion(fn () => app(ContenidoDeLineaBase::class)->desdeTexto($tipo, $texto)))->toBe($mensaje);
})->with([
    'vacío' => [TipoLineaBase::Costo, "  \n ", 'Escribe al menos una línea.'],
    'faltan campos' => [TipoLineaBase::Alcance, "Bien; paquete; 1\nSolo un nombre", 'Línea 2: debe tener 3 campos separados por punto y coma (nombre; tipo; prioridad).'],
    'prioridad no entera' => [TipoLineaBase::Alcance, 'Informes; entregable; alta', 'Línea 1: la prioridad debe ser un número entero mayor que 0.'],
    'fecha inválida' => [TipoLineaBase::Cronograma, 'Análisis; 2026-13-01; 2026-12-10; no', 'Línea 1: las fechas van como AAAA-MM-DD.'],
    'fin antes del inicio' => [TipoLineaBase::Cronograma, 'Análisis; 2026-12-10; 2026-12-01; no', 'Línea 1: el fin no puede ser anterior al inicio.'],
    'hito desconocido' => [TipoLineaBase::Cronograma, 'Análisis; 2026-12-01; 2026-12-10; quizá', 'Línea 1: el último campo es «sí» o «no» (si es un hito).'],
    'monto negativo' => [TipoLineaBase::Costo, 'Desarrollo; -5', 'Línea 1: el monto debe ser un número de 0 o más.'],
    'nombre vacío' => [TipoLineaBase::Costo, ' ; 100', 'Línea 1: ningún campo puede quedar vacío.'],
]);

it('explica el formato de cada tipo', function () {
    $contenido = app(ContenidoDeLineaBase::class);

    expect($contenido->formato(TipoLineaBase::Alcance))->toBe('nombre; tipo; prioridad')
        ->and($contenido->formato(TipoLineaBase::Cronograma))->toBe('nombre; inicio (AAAA-MM-DD); fin (AAAA-MM-DD); hito (sí o no)')
        ->and($contenido->formato(TipoLineaBase::Costo))->toBe('concepto; monto');
});
