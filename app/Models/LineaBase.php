<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoLineaBase;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\LineaBaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Versión de una línea base de alcance, cronograma o costo (colección `lineas_base`,
 * ADR-002 y ADR-005). El `snapshot` es la copia inmutable de esa versión; una propuesta
 * sin aprobar no tiene `fecha_aprobacion` (spec 020, data-model.md).
 *
 * @phpstan-type ElementoAlcance array{nombre: string, tipo: string, prioridad: int}
 * @phpstan-type Actividad array{nombre: string, inicio: string, fin: string, es_hito: bool}
 * @phpstan-type PartidaPresupuesto array{concepto: string, monto: float}
 * @phpstan-type Snapshot array{elementos?: list<ElementoAlcance>, actividades?: list<Actividad>, partidas?: list<PartidaPresupuesto>}
 *
 * @property string $id
 * @property string $proyecto_id
 * @property TipoLineaBase $tipo
 * @property int $version
 * @property bool $vigente
 * @property Carbon|null $fecha_aprobacion
 * @property string|null $solicitud_cambio_id
 * @property Snapshot $snapshot
 */
#[Fillable(['proyecto_id', 'tipo', 'version', 'vigente', 'fecha_aprobacion', 'solicitud_cambio_id', 'snapshot'])]
class LineaBase extends Model
{
    /** @use HasFactory<LineaBaseFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'lineas_base';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLineaBase::class,
            'version' => 'integer',
            'vigente' => 'boolean',
            'fecha_aprobacion' => 'datetime',
        ];
    }

    /**
     * La versión vigente de ese tipo en el proyecto, o null si no hay ninguna aprobada.
     */
    public static function vigenteDe(string $proyectoId, TipoLineaBase $tipo): ?self
    {
        return self::query()
            ->where('proyecto_id', $proyectoId)
            ->where('tipo', $tipo->value)
            ->where('vigente', true)
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Suma de las partidas: el presupuesto (BAC) si es la línea base de costo; 0 en las demás.
     */
    public function montoTotal(): float
    {
        return (float) array_sum(array_column($this->snapshot['partidas'] ?? [], 'monto'));
    }
}
