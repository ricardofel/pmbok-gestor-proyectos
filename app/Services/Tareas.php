<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoTarea;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Tareas en un Kanban y registro de horas y costos reales (spec 007, CU-19 y CU-20).
 */
final class Tareas
{
    /**
     * Una tarea en curso no está terminada: al 100 % se mueve a «hecha».
     */
    public const AVANCE_MAXIMO_EN_CURSO = 99;

    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * Tareas por columna, nombre de sus responsables, horas y costo de cada tarea y costo
     * real del proyecto, con una consulta por colección.
     *
     * @return array{columnas: array<string, list<Tarea>>, nombres: array<string, string>, horas: array<string, float>, costos: array<string, float>, costo_real: float}
     */
    public function tablero(Proyecto $proyecto): array
    {
        $tareas = $proyecto->tareas()->orderBy('created_at')->get();
        $registros = $proyecto->registrosHoras()->get(['tarea_id', 'horas', 'costo']);
        $responsables = $tareas->pluck('responsable_id')->filter()->unique()->values()->all();

        $columnas = [];
        foreach (EstadoTarea::cases() as $estado) {
            $columnas[$estado->value] = $tareas->filter(fn (Tarea $tarea): bool => $tarea->estado === $estado)->values()->all();
        }

        return [
            'columnas' => $columnas,
            'nombres' => Usuario::query()->whereIn('id', $responsables)->pluck('nombre', 'id')->all(),
            'horas' => $registros->groupBy('tarea_id')->map(fn (Collection $grupo): float => (float) $grupo->sum('horas'))->all(),
            'costos' => $registros->groupBy('tarea_id')->map(fn (Collection $grupo): float => (float) $grupo->sum('costo'))->all(),
            'costo_real' => (float) $registros->sum('costo'),
        ];
    }

    /**
     * Quien puede ser responsable de una tarea: el gerente y las personas activas del equipo.
     *
     * @return Collection<int, Usuario>
     */
    public function responsablesPosibles(Proyecto $proyecto): Collection
    {
        $ids = $proyecto->membresias()->pluck('usuario_id')->push($proyecto->gerente_id)->filter()->unique()->values()->all();

        return Usuario::query()->whereIn('id', $ids)->where('activo', true)->orderBy('nombre')->get();
    }

    /**
     * @param  array{titulo: string, responsable_id?: string|null, fecha_inicio?: string|null, fecha_fin?: string|null}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite o el responsable no es del equipo
     */
    public function crear(Usuario $gerente, Proyecto $proyecto, array $datos): Tarea
    {
        $this->asegurar($gerente, $proyecto);
        $responsable = $datos['responsable_id'] ?? null;

        if ($responsable !== null && ! $this->responsablesPosibles($proyecto)->contains('id', $responsable)) {
            throw ValidationException::withMessages(['responsable_id' => 'Elige a una persona del equipo del proyecto.']);
        }

        $tarea = $proyecto->tareas()->create([
            'titulo' => $datos['titulo'],
            'estado' => EstadoTarea::PorHacer,
            'avance' => 0,
            'responsable_id' => $responsable,
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
        ]);

        $this->auditoria->registrar(AccionAuditoria::AltaTarea, 'tarea', $tarea->id, null, [
            'titulo' => $tarea->titulo,
            'responsable_id' => $responsable,
        ], $gerente);

        return $tarea;
    }

    /**
     * «Hecha» fija el avance en 100 y «por hacer» en 0; «en curso» guarda el indicado o
     * conserva el que tenía, sin llegar a 100: eso es «hecha» (FR-004).
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite
     */
    public function mover(Usuario $gerente, Proyecto $proyecto, Tarea $tarea, EstadoTarea $estado, ?int $avance): void
    {
        $this->asegurar($gerente, $proyecto);
        $antes = ['estado' => $tarea->estado->value, 'avance' => $tarea->avance];

        $tarea->update([
            'estado' => $estado,
            'avance' => match ($estado) {
                EstadoTarea::Hecha => 100,
                EstadoTarea::PorHacer => 0,
                EstadoTarea::EnCurso => min($avance ?? $tarea->avance, self::AVANCE_MAXIMO_EN_CURSO),
            },
        ]);

        $this->auditoria->registrar(AccionAuditoria::MovimientoTarea, 'tarea', $tarea->id, $antes, [
            'estado' => $tarea->estado->value,
            'avance' => $tarea->avance,
        ], $gerente);
    }

    /**
     * @param  array{fecha: string, horas: float, costo: float}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite
     */
    public function registrarHoras(Usuario $gerente, Proyecto $proyecto, Tarea $tarea, array $datos): RegistroHoras
    {
        $this->asegurar($gerente, $proyecto);

        $registro = $proyecto->registrosHoras()->create([
            'tarea_id' => $tarea->id,
            'usuario_id' => $gerente->id,
            'fecha' => $datos['fecha'],
            'horas' => $datos['horas'],
            'costo' => $datos['costo'],
        ]);

        $this->auditoria->registrar(AccionAuditoria::RegistroHoras, 'registro_horas', $registro->id, null, [
            'tarea' => $tarea->titulo,
            'fecha' => $datos['fecha'],
            'horas' => $datos['horas'],
            'costo' => $datos['costo'],
        ], $gerente);

        $this->fase->completar($gerente, $proyecto, 'registro-de-horas-y-costos');

        return $registro;
    }

    private function asegurar(Usuario $gerente, Proyecto $proyecto): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->fase->asegurar($proyecto);
    }
}
