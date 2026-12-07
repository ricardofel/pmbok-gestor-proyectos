<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\RolProyecto;
use Carbon\CarbonImmutable;
use Database\Factories\ProyectoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Proyecto del portafolio con sus 5 fases embebidas (spec 003, data-model.md; ADR-002).
 * Las reglas para cambiar de fase están en App\Services\Fases.
 *
 * @phpstan-type Entregable array{clave: string, nombre: string, dominios: list<string>, completado: bool}
 * @phpstan-type Propuesta array{fecha: string, usuario_id: string, comentario: string|null}
 * @phpstan-type Decision array{fecha: string, usuario_id: string, comentario: string, aprobada: bool}
 * @phpstan-type DatosDeFase array{fase: string, fecha_inicio: string|null, completada: bool, entregables: list<Entregable>, propuesta: Propuesta|null, aprobaciones: list<Decision>}
 *
 * @property string $id
 * @property string $nombre
 * @property string $gerente_id
 * @property Fase $fase_actual
 * @property EstadoProyecto $estado
 * @property list<DatosDeFase> $fases
 * @property int|null $version contador de cambios del motor de fases (R4)
 */
#[Fillable(['nombre', 'gerente_id', 'fase_actual', 'estado', 'fases'])]
class Proyecto extends Model
{
    /** @use HasFactory<ProyectoFactory> */
    use HasFactory;

    protected $table = 'proyectos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase_actual' => Fase::class,
            'estado' => EstadoProyecto::class,
        ];
    }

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

    /**
     * Fecha embebida (texto ISO 8601 en UTC, research R1) en la hora de la aplicación.
     */
    public static function fechaLegible(string $fecha): string
    {
        return CarbonImmutable::parse($fecha)->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i');
    }

    /**
     * Si el proyecto tiene algún Aprobador activo, sin contar a la persona indicada (ADR-004).
     */
    public function tieneAprobadorActivo(?string $exceptoUsuarioId = null): bool
    {
        $aprobadores = $this->membresias()
            ->where('rol', RolProyecto::Aprobador->value)
            ->pluck('usuario_id')
            ->reject(fn (string $id): bool => $id === $exceptoUsuarioId)
            ->all();

        return $aprobadores !== []
            && Usuario::query()->whereIn('id', $aprobadores)->where('activo', true)->exists();
    }

    public function estaArchivado(): bool
    {
        return $this->estado === EstadoProyecto::Archivado;
    }

    /**
     * @return DatosDeFase
     */
    public function datosDeFase(Fase $fase): array
    {
        return $this->fases[$fase->posicion()];
    }

    /**
     * @return DatosDeFase
     */
    public function faseEnCurso(): array
    {
        return $this->datosDeFase($this->fase_actual);
    }

    /**
     * Entregables obligatorios de la fase actual que aún no están completos (CU-11).
     *
     * @return list<Entregable>
     */
    public function entregablesPendientes(): array
    {
        return array_values(array_filter(
            $this->faseEnCurso()['entregables'],
            fn (array $entregable): bool => ! $entregable['completado'],
        ));
    }
}
