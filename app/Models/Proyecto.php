<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RolProyecto;
use Database\Factories\ProyectoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Proyecto en su forma mínima para autorizar (spec 002); la spec 003 lo completa.
 *
 * @property string $id
 * @property string $nombre
 * @property string $gerente_id
 */
#[Fillable(['nombre', 'gerente_id'])]
class Proyecto extends Model
{
    /** @use HasFactory<ProyectoFactory> */
    use HasFactory;

    protected $table = 'proyectos';

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function gerente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'gerente_id');
    }

    /**
     * @return HasMany<Membresia, $this>
     */
    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class, 'proyecto_id');
    }

    public function esGerente(Usuario $usuario): bool
    {
        return $this->gerente_id === $usuario->id;
    }

    /**
     * Papel del usuario en este proyecto por su membresía, o null si no tiene.
     */
    public function rolDe(Usuario $usuario): ?RolProyecto
    {
        return $this->membresias()->where('usuario_id', $usuario->id)->first()?->rol;
    }
}
