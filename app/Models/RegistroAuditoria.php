<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccionAuditoria;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Una acción en la bitácora (colección `auditoria`, RQ-02). No se modifica ni se borra.
 *
 * @property string $id
 * @property string|null $usuario_id
 * @property AccionAuditoria $accion
 * @property string $entidad
 * @property string|null $entidad_id
 * @property Carbon $fecha
 * @property array<string, mixed>|null $valor_anterior
 * @property array<string, mixed>|null $valor_nuevo
 */
#[Fillable(['usuario_id', 'accion', 'entidad', 'entidad_id', 'fecha', 'valor_anterior', 'valor_nuevo'])]
class RegistroAuditoria extends Model
{
    public $timestamps = false;

    protected $table = 'auditoria';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accion' => AccionAuditoria::class,
            'fecha' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Los registros de la bitácora no se modifican.'));
        static::deleting(fn (): never => throw new LogicException('Los registros de la bitácora no se borran.'));
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
