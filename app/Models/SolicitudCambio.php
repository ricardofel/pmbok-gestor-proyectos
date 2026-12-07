<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoSolicitudCambio;
use App\Enums\TipoLineaBase;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\SolicitudCambioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Solicitud de cambio sobre una línea base (colección `solicitudes_cambio`, spec 020).
 * Lleva el `snapshot` completo que tendría la versión nueva; al aprobarse, la versión
 * creada queda en `linea_base_id`.
 *
 * @phpstan-import-type Snapshot from LineaBase
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $solicitante_id
 * @property string $descripcion
 * @property string $justificacion
 * @property string $analisis_impacto
 * @property TipoLineaBase $tipo_linea_base
 * @property Snapshot $snapshot_propuesto
 * @property EstadoSolicitudCambio $estado
 * @property Carbon $fecha
 * @property string|null $resuelta_por
 * @property Carbon|null $fecha_resolucion
 * @property string|null $motivo_rechazo
 * @property string|null $linea_base_id
 */
#[Fillable([
    'proyecto_id', 'solicitante_id', 'descripcion', 'justificacion', 'analisis_impacto', 'tipo_linea_base',
    'snapshot_propuesto', 'estado', 'fecha', 'resuelta_por', 'fecha_resolucion', 'motivo_rechazo', 'linea_base_id',
])]
class SolicitudCambio extends Model
{
    /** @use HasFactory<SolicitudCambioFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'solicitudes_cambio';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo_linea_base' => TipoLineaBase::class,
            'estado' => EstadoSolicitudCambio::class,
            'fecha' => 'datetime',
            'fecha_resolucion' => 'datetime',
        ];
    }
}
