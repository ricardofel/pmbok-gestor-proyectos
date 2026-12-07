<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoEntregable;
use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\EntregableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable presentado al cliente (colección `entregables`, spec 020), con sus
 * evidencias de conformidad embebidas.
 *
 * @phpstan-type EvidenciaConformidad array{fecha: string, usuario_id: string, aceptado: bool, comentario: string, motivo: string|null, adjunto: string|null}
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $nombre
 * @property EstadoEntregable $estado
 * @property list<EvidenciaConformidad> $evidencias
 */
#[Fillable(['proyecto_id', 'nombre', 'estado', 'evidencias'])]
class Entregable extends Model
{
    /** @use HasFactory<EntregableFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'entregables';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['evidencias' => []];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoEntregable::class,
        ];
    }
}
