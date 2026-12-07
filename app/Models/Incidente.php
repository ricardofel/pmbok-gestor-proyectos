<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoIncidente;
use App\Enums\PrioridadIncidente;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\IncidenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Incidente del proyecto (colección `incidentes`, spec 020).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $descripcion
 * @property PrioridadIncidente $prioridad
 * @property string|null $responsable
 * @property EstadoIncidente $estado
 * @property string|null $resolucion
 * @property Carbon|null $fecha_resolucion
 */
#[Fillable(['proyecto_id', 'descripcion', 'prioridad', 'responsable', 'estado', 'resolucion', 'fecha_resolucion'])]
class Incidente extends Model
{
    /** @use HasFactory<IncidenteFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'incidentes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prioridad' => PrioridadIncidente::class,
            'estado' => EstadoIncidente::class,
            'fecha_resolucion' => 'datetime',
        ];
    }
}
