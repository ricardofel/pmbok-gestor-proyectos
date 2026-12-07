<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\RolProyecto;
use App\Http\Requests\Proyectos\FiltrarPortafolioRequest;
use App\Http\Requests\Proyectos\GuardarProyectoRequest;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\EquipoDelProyecto;
use App\Services\Portafolio;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Portafolio, registro y ficha de los proyectos (spec 003, CU-07 a CU-09). Las rutas
 * exigen `viewAny`, `create`, `view` o `administrar`.
 */
final class ProyectoController extends Controller
{
    public function __construct(
        private readonly Portafolio $portafolio,
        private readonly EquipoDelProyecto $equipo,
    ) {}

    public function index(FiltrarPortafolioRequest $peticion, #[CurrentUser] Usuario $usuario): View
    {
        return view('proyectos.index', [
            'proyectos' => $this->portafolio->consultar($usuario, $peticion->filtros()),
            'filtros' => $peticion->filtros(),
            'fases' => Fase::cases(),
            'estados' => EstadoProyecto::cases(),
            'gerentes' => $this->portafolio->gerentesDisponibles(),
        ]);
    }

    public function create(): View
    {
        return view('proyectos.create', ['gerentes' => $this->portafolio->gerentesDisponibles()]);
    }

    public function store(GuardarProyectoRequest $peticion, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $proyecto = $this->portafolio->registrar($autor, $peticion->string('nombre')->value(), $this->gerente($peticion));

        return to_route('proyectos.show', $proyecto)->with('aviso', 'Proyecto registrado. Empieza en la fase Inicio.');
    }

    public function show(Proyecto $proyecto): View
    {
        $miembros = $this->equipo->miembros($proyecto);

        return view('proyectos.show', [
            'proyecto' => $proyecto,
            'gerente' => $proyecto->gerente,
            'miembros' => $miembros,
            'candidatos' => Gate::allows('update', $proyecto) ? $this->equipo->candidatos($proyecto) : collect(),
            'papeles' => RolProyecto::cases(),
            'personas' => $this->personasDeLasDecisiones($proyecto),
        ]);
    }

    public function edit(Proyecto $proyecto): View
    {
        return view('proyectos.edit', [
            'proyecto' => $proyecto,
            'gerentes' => $this->portafolio->gerentesDisponibles(),
        ]);
    }

    public function update(GuardarProyectoRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $this->portafolio->actualizar($autor, $proyecto, $peticion->string('nombre')->value(), $this->gerente($peticion));

        return to_route('proyectos.show', $proyecto)->with('aviso', 'Proyecto actualizado.');
    }

    private function gerente(GuardarProyectoRequest $peticion): Usuario
    {
        $gerente = $peticion->gerente();
        abort_if($gerente === null, 422);

        return $gerente;
    }

    /**
     * Nombres de quienes propusieron o decidieron, para el historial de la ficha.
     *
     * @return array<string, string>
     */
    private function personasDeLasDecisiones(Proyecto $proyecto): array
    {
        $ids = [];

        foreach ($proyecto->fases as $fase) {
            $ids = [...$ids, ...array_column($fase['aprobaciones'], 'usuario_id')];

            if ($fase['propuesta'] !== null) {
                $ids[] = $fase['propuesta']['usuario_id'];
            }
        }

        /** @var array<string, string> $nombres */
        $nombres = Usuario::query()->whereIn('id', array_values(array_unique($ids)))->pluck('nombre', 'id')->all();

        return $nombres;
    }
}
