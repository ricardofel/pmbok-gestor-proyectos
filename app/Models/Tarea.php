<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoTarea;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\TareaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Tarea del proyecto (colección `tareas`, spec 020): una tarjeta del Kanban con su avance.
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $titulo
 * @property EstadoTarea $estado
 * @property int $avance porcentaje de 0 a 100
 * @property string|null $responsable_id
 * @property Carbon|null $fecha_inicio
 * @property Carbon|null $fecha_fin
 */
#[Fillable(['proyecto_id', 'titulo', 'estado', 'avance', 'responsable_id', 'fecha_inicio', 'fecha_fin'])]
class Tarea extends Model
{
    /** @use HasFactory<TareaFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'tareas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoTarea::class,
            'avance' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }

    /**
     * @return HasMany<RegistroHoras, $this>
     */
    public function registrosHoras(): HasMany
    {
        return $this->hasMany(RegistroHoras::class, 'tarea_id');
    }
}
