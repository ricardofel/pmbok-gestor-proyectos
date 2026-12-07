<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fase;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\LeccionAprendidaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Lección aprendida de un proyecto (colección `lecciones`, spec 020). Se registra en
 * Seguimiento y control o en el Cierre, y se consulta desde otros proyectos (R-009).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $usuario_id
 * @property Fase $fase
 * @property string $descripcion
 * @property Carbon $fecha
 */
#[Fillable(['proyecto_id', 'usuario_id', 'fase', 'descripcion', 'fecha'])]
class LeccionAprendida extends Model
{
    /** @use HasFactory<LeccionAprendidaFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'lecciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase' => Fase::class,
            'fecha' => 'date',
        ];
    }
}
