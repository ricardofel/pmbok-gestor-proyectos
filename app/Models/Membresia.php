<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RolProyecto;
use Database\Factories\MembresiaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Papel de un usuario en un proyecto (colección `membresias`, DE-01 a DE-03).
 * En la spec 002 solo se lee para autorizar; la asigna el gerente en la spec 003.
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $usuario_id
 * @property RolProyecto $rol
 * @property Carbon $desde
 */
#[Fillable(['proyecto_id', 'usuario_id', 'rol', 'desde'])]
class Membresia extends Model
{
    /** @use HasFactory<MembresiaFactory> */
    use HasFactory;

    protected $table = 'membresias';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rol' => RolProyecto::class,
            'desde' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * @return BelongsTo<Proyecto, $this>
     */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }
}
