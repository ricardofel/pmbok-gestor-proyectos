<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Registro de proyectos y portafolio (spec 003, CU-07 a CU-09, FR-001 a FR-005).
 */
final class Portafolio
{
    private const PROYECTOS_POR_PAGINA = 25;

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly Fases $fases,
    ) {}

    /**
     * Personas que pueden ser gerentes: activas y con rol Gerente de proyecto.
     *
     * @return Collection<int, Usuario>
     */
    public function gerentesDisponibles(): Collection
    {
        return Usuario::query()
            ->where('rol', Rol::Administrador->value)
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();
    }

    /**
     * @throws ValidationException si el gerente no es válido
     */
    public function registrar(Usuario $autor, string $nombre, Usuario $gerente): Proyecto
    {
        $this->asegurarGerenteValido($gerente);

        $proyecto = Proyecto::create([
            'nombre' => $nombre,
            'gerente_id' => $gerente->id,
            'fase_actual' => Fase::Inicio,
            'estado' => EstadoProyecto::EnCurso,
            'fases' => $this->fases->fasesIniciales(),
        ]);

        $this->auditoria->registrar(AccionAuditoria::Alta, 'proyecto', $proyecto->id, null, [
            'nombre' => $nombre,
            'gerente_id' => $gerente->id,
            'fase_actual' => Fase::Inicio->value,
            'estado' => EstadoProyecto::EnCurso->value,
        ], $autor);

        return $proyecto;
    }

    /**
     * Cambia el nombre y el gerente; cada cambio va a la bitácora por separado (FR-003).
     *
     * @throws ValidationException si el gerente no es válido o ya está en el equipo
     */
    public function actualizar(Usuario $autor, Proyecto $proyecto, string $nombre, Usuario $gerente): void
    {
        $nombreAnterior = $proyecto->nombre;
        $gerenteAnterior = $proyecto->gerente_id;

        if ($gerente->id !== $gerenteAnterior) {
            $this->asegurarGerenteValido($gerente);
            $this->asegurarQueNoEsMiembro($proyecto, $gerente);
        }

        $proyecto->update(['nombre' => $nombre, 'gerente_id' => $gerente->id]);

        if ($nombre !== $nombreAnterior) {
            $this->auditoria->registrar(AccionAuditoria::Edicion, 'proyecto', $proyecto->id, ['nombre' => $nombreAnterior], ['nombre' => $nombre], $autor);
        }

        if ($gerente->id !== $gerenteAnterior) {
            $this->auditoria->registrar(AccionAuditoria::AsignacionGerente, 'proyecto', $proyecto->id, ['gerente_id' => $gerenteAnterior], ['gerente_id' => $gerente->id], $autor);
        }
    }

    /**
     * Los proyectos que la persona puede ver, con los filtros combinados (FR-004, FR-005).
     *
     * @param  array{fase?: string|null, gerente?: string|null, estado?: string|null}  $filtros
     * @return LengthAwarePaginator<int, Proyecto>
     */
    public function consultar(Usuario $persona, array $filtros): LengthAwarePaginator
    {
        return Proyecto::query()
            ->with('gerente')
            ->when(! $persona->esSuperadmin(), fn (Builder $consulta) => $this->soloLosSuyos($consulta, $persona))
            ->when($filtros['fase'] ?? null, fn (Builder $consulta, string $fase) => $consulta->where('fase_actual', $fase))
            ->when($filtros['gerente'] ?? null, fn (Builder $consulta, string $gerente) => $consulta->where('gerente_id', $gerente))
            ->when($filtros['estado'] ?? null, fn (Builder $consulta, string $estado) => $consulta->where('estado', $estado))
            ->orderBy('nombre')
            ->paginate(self::PROYECTOS_POR_PAGINA)
            ->withQueryString();
    }

    /**
     * @param  Builder<Proyecto>  $consulta
     * @return Builder<Proyecto>
     */
    private function soloLosSuyos(Builder $consulta, Usuario $persona): Builder
    {
        $conMembresia = Membresia::query()->where('usuario_id', $persona->id)->pluck('proyecto_id')->all();

        return $consulta->where(fn (Builder $donde) => $donde
            ->where('gerente_id', $persona->id)
            ->orWhereIn('id', $conMembresia));
    }

    private function asegurarGerenteValido(Usuario $gerente): void
    {
        if ($gerente->rol !== Rol::Administrador || ! $gerente->activo) {
            throw ValidationException::withMessages([
                'gerente_id' => 'El gerente debe ser una persona activa con el rol Gerente de proyecto.',
            ]);
        }
    }

    private function asegurarQueNoEsMiembro(Proyecto $proyecto, Usuario $gerente): void
    {
        if ($proyecto->rolDe($gerente) !== null) {
            throw ValidationException::withMessages([
                'gerente_id' => 'Esa persona ya está en el equipo del proyecto: quítala del equipo antes de hacerla gerente.',
            ]);
        }
    }
}
