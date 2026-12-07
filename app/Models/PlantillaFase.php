<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fase;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregables obligatorios configurados para una fase (CU-05, research R2). Cada
 * proyecto copia la lista cuando empieza esa fase.
 *
 * @property string $id
 * @property Fase $fase
 * @property list<array{clave: string, nombre: string, dominios: list<string>}> $entregables
 */
#[Fillable(['fase', 'entregables'])]
class PlantillaFase extends Model
{
    protected $table = 'plantillas_fase';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fase' => Fase::class];
    }
}
