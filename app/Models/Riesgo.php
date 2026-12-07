<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoRiesgo;
use App\Enums\Severidad;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\RiesgoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Riesgo del registro de riesgos (colección `riesgos`, spec 020). Probabilidad e impacto
 * de 1 a 5 (research R3).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $descripcion
 * @property int $probabilidad
 * @property int $impacto
 * @property string $respuesta
 * @property string $responsable
 * @property EstadoRiesgo $estado
 * @property string|null $disparadores
 */
#[Fillable(['proyecto_id', 'descripcion', 'probabilidad', 'impacto', 'respuesta', 'responsable', 'estado', 'disparadores'])]
class Riesgo extends Model
{
    /** @use HasFactory<RiesgoFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'riesgos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'probabilidad' => 'integer',
            'impacto' => 'integer',
            'estado' => EstadoRiesgo::class,
        ];
    }

    /**
     * Probabilidad × impacto, de 1 a 25.
     */
    public function severidad(): int
    {
        return $this->probabilidad * $this->impacto;
    }

    public function nivel(): Severidad
    {
        return Severidad::desde($this->severidad());
    }

    public function esAlto(): bool
    {
        return $this->nivel() === Severidad::Alta;
    }
}
