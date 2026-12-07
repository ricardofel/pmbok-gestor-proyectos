<?php

use App\Enums\EnfoqueDesarrollo;
use App\Enums\EstadoEntregable;
use App\Enums\EstadoIncidente;
use App\Enums\EstadoRiesgo;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\EstadoTarea;
use App\Enums\Nivel;
use App\Enums\PrioridadIncidente;
use App\Enums\ResponsabilidadRaci;
use App\Enums\Severidad;
use App\Enums\TipoLineaBase;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection as ConexionMongoDb;

/**
 * Índices de una colección sin el de `_id`, como «campo,campo» y « único» si lo es.
 *
 * @return list<string>
 */
function indicesDeLaColeccion(string $coleccion): array
{
    /** @var ConexionMongoDb $conexion */
    $conexion = DB::connection('mongodb');
    $indices = [];

    foreach ($conexion->getDatabase()->selectCollection($coleccion)->listIndexes() as $indice) {
        if ($indice->getName() !== '_id_') {
            $indices[] = implode(',', array_keys($indice->getKey())).($indice->isUnique() ? ' único' : '');
        }
    }

    sort($indices);

    return $indices;
}

it('crea la colección con los índices de ADR-002 (FR-002)', function (string $coleccion, array $esperados) {
    expect(indicesDeLaColeccion($coleccion))->toBe($esperados);
})->with([
    'lineas_base' => ['lineas_base', ['proyecto_id,tipo,version único']],
    'tareas' => ['tareas', ['proyecto_id,estado', 'responsable_id']],
    'registros_horas' => ['registros_horas', ['proyecto_id,fecha', 'tarea_id']],
    'incidentes' => ['incidentes', ['proyecto_id,estado']],
    'entregables' => ['entregables', ['proyecto_id,estado']],
    'solicitudes_cambio' => ['solicitudes_cambio', ['proyecto_id,estado']],
    'riesgos' => ['riesgos', ['proyecto_id,estado']],
    'lecciones' => ['lecciones', ['proyecto_id']],
    'cortes_evm' => ['cortes_evm', ['proyecto_id,fecha_corte']],
]);

it('cada valor de los enumerados nuevos tiene etiqueta en español (P-14)', function (string $enumerado) {
    foreach ($enumerado::cases() as $caso) {
        expect($caso->etiqueta())->toBeString()->toBeTruthy();
    }
})->with([
    TipoLineaBase::class,
    EnfoqueDesarrollo::class,
    Nivel::class,
    ResponsabilidadRaci::class,
    EstadoTarea::class,
    PrioridadIncidente::class,
    EstadoIncidente::class,
    EstadoEntregable::class,
    EstadoSolicitudCambio::class,
    EstadoRiesgo::class,
    Severidad::class,
]);
