<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\RegistroHorasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Horas y costo real registrados en una tarea (colección `registros_horas`, spec 020).
 * El costo real (AC) a una fecha es la suma de `costo` hasta esa fecha.
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $tarea_id
 * @property string $usuario_id
 * @property Carbon $fecha
 * @property float $horas
 * @property float $costo
 */
#[Fillable(['proyecto_id', 'tarea_id', 'usuario_id', 'fecha', 'horas', 'costo'])]
class RegistroHoras extends Model
{
    /** @use HasFactory<RegistroHorasFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'registros_horas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'horas' => 'float',
            'costo' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Tarea, $this>
     */
    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
