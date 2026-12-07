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
 * @phpstan-type EntregableObligatorio array{clave: string, nombre: string, dominios: list<string>, completado: bool}
 * @phpstan-type Propuesta array{fecha: string, usuario_id: string, comentario: string|null}
 * @phpstan-type Decision array{fecha: string, usuario_id: string, comentario: string, aprobada: bool}
 * @phpstan-type DatosDeFase array{fase: string, fecha_inicio: string|null, completada: bool, entregables: list<EntregableObligatorio>, propuesta: Propuesta|null, aprobaciones: list<Decision>}
 *
 * Embebidos de las fases (spec 020, data-model.md; ADR-002):
 * @phpstan-type AprobacionActa array{fecha: string, usuario_id: string, comentario: string}
 * @phpstan-type Acta array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar: float, fecha_inicio: string, fecha_fin: string, supuestos: string, restricciones: string, aprobada: bool, aprobacion: AprobacionActa|null}
 * @phpstan-type Interesado array{id: string, nombre: string, rol: string, poder: string, interes: string, estrategia: string}
 * @phpstan-type AsignacionRaci array{actividad: string, persona: string, responsabilidad: string}
 * @phpstan-type Plan array{enfoque: string, plan_comunicaciones: string, criterios_calidad: list<string>, raci: list<AsignacionRaci>}
 * @phpstan-type InformeFinal array{comparacion_alcance: string, comparacion_plazo: string, comparacion_costo: string, comparacion_calidad: string, fecha: string}
 *
 * @property string $id
 * @property string $nombre
 * @property string $gerente_id
 * @property Fase $fase_actual
 * @property EstadoProyecto $estado
 * @property list<DatosDeFase> $fases
 * @property int|null $version contador de cambios del motor de fases (R4)
 * @property Acta|null $acta
 * @property list<Interesado> $interesados
 * @property Plan|null $plan
 * @property InformeFinal|null $informe_final
 */
#[Fillable(['nombre', 'gerente_id', 'fase_actual', 'estado', 'fases', 'acta', 'interesados', 'plan', 'informe_final'])]
class Proyecto extends Model
{
    /** @use HasFactory<ProyectoFactory> */
    use HasFactory;

    protected $table = 'proyectos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['interesados' => []];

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

    /**
     * @return HasMany<LineaBase, $this>
     */
    public function lineasBase(): HasMany
    {
        return $this->hasMany(LineaBase::class, 'proyecto_id');
    }

    /**
     * @return HasMany<Tarea, $this>
     */
    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class, 'proyecto_id');
    }

    /**
     * @return HasMany<RegistroHoras, $this>
     */
    public function registrosHoras(): HasMany
    {
        return $this->hasMany(RegistroHoras::class, 'proyecto_id');
    }

    /**
     * @return HasMany<Incidente, $this>
     */
    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'proyecto_id');
    }

    /**
     * @return HasMany<Entregable, $this>
     */
    public function entregables(): HasMany
    {
        return $this->hasMany(Entregable::class, 'proyecto_id');
    }

    /**
     * @return HasMany<SolicitudCambio, $this>
     */
    public function solicitudesCambio(): HasMany
    {
        return $this->hasMany(SolicitudCambio::class, 'proyecto_id');
    }

    /**
     * @return HasMany<Riesgo, $this>
     */
    public function riesgos(): HasMany
    {
        return $this->hasMany(Riesgo::class, 'proyecto_id');
    }

    /**
     * @return HasMany<LeccionAprendida, $this>
     */
    public function lecciones(): HasMany
    {
        return $this->hasMany(LeccionAprendida::class, 'proyecto_id');
    }

    /**
     * @return HasMany<CorteValorGanado, $this>
     */
    public function cortesValorGanado(): HasMany
    {
        return $this->hasMany(CorteValorGanado::class, 'proyecto_id');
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
     * @return list<EntregableObligatorio>
     */
    public function entregablesPendientes(): array
    {
        return array_values(array_filter(
            $this->faseEnCurso()['entregables'],
            fn (array $entregable): bool => ! $entregable['completado'],
        ));
    }
}
