<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EnfoqueDesarrollo;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\ResponsabilidadRaci;
use App\Enums\TipoLineaBase;
use App\Http\Requests\Planificacion\GuardarActividadCronogramaRequest;
use App\Http\Requests\Planificacion\GuardarElementoAlcanceRequest;
use App\Http\Requests\Planificacion\GuardarPartidaCostoRequest;
use App\Http\Requests\Planificacion\GuardarPlanRequest;
use App\Http\Requests\Planificacion\GuardarRaciRequest;
use App\Http\Requests\Planificacion\GuardarRiesgoRequest;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\Usuario;
use App\Services\PlanificacionDelProyecto;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Pantalla y acciones de la fase de Planificación: plan, RACI, riesgos y líneas base (spec 004).
 */
final class PlanificacionDelProyectoController extends Controller
{
    public function __construct(private readonly PlanificacionDelProyecto $planificacion) {}

    public function show(Proyecto $proyecto): View
    {
        $alcance = $this->lineaBaseParaMostrar($proyecto, TipoLineaBase::Alcance);
        $cronograma = $this->lineaBaseParaMostrar($proyecto, TipoLineaBase::Cronograma);
        $costo = $this->lineaBaseParaMostrar($proyecto, TipoLineaBase::Costo);

        $listasParaAprobar = $alcance !== null
            && $cronograma !== null
            && $costo !== null
            && ($alcance->fecha_aprobacion === null || $cronograma->fecha_aprobacion === null || $costo->fecha_aprobacion === null);

        return view('proyectos.planificacion', [
            'proyecto' => $proyecto,
            'plan' => $proyecto->plan,
            'raci' => $proyecto->plan['raci'] ?? [],
            'riesgos' => $proyecto->riesgos()->get(),
            'alcance' => $alcance,
            'cronograma' => $cronograma,
            'costo' => $costo,
            'listasParaAprobar' => $listasParaAprobar,
            'enfoques' => EnfoqueDesarrollo::cases(),
            'responsabilidades' => ResponsabilidadRaci::cases(),
            'enInicioAun' => $proyecto->fase_actual === Fase::Inicio,
            'editable' => $proyecto->fase_actual === Fase::Planificacion && $proyecto->estado === EstadoProyecto::EnCurso,
        ]);
    }

    public function guardarPlan(GuardarPlanRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->guardarPlan($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Plan del proyecto guardado.');
    }

    public function agregarRaci(GuardarRaciRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->agregarRaci($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Asignación RACI añadida.');
    }

    public function quitarRaci(Proyecto $proyecto, int $indice, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $encontrada = $this->planificacion->quitarRaci($gerente, $proyecto, $indice);
        abort_unless($encontrada, 404);

        return to_route('proyectos.planificacion.show', $proyecto)->with('aviso', 'Asignación RACI eliminada.');
    }

    public function registrarRiesgo(GuardarRiesgoRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->registrarRiesgo($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Riesgo registrado.');
    }

    public function actualizarRiesgo(
        GuardarRiesgoRequest $peticion,
        Proyecto $proyecto,
        Riesgo $riesgo,
        #[CurrentUser] Usuario $gerente,
    ): RedirectResponse {
        abort_unless($riesgo->proyecto_id === $proyecto->id, 404);
        $this->planificacion->actualizarRiesgo($gerente, $proyecto, $riesgo, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Riesgo actualizado.');
    }

    public function quitarRiesgo(Proyecto $proyecto, Riesgo $riesgo, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        abort_unless($riesgo->proyecto_id === $proyecto->id, 404);
        $this->planificacion->quitarRiesgo($gerente, $proyecto, $riesgo);

        return to_route('proyectos.planificacion.show', $proyecto)->with('aviso', 'Riesgo eliminado.');
    }

    public function agregarElementoAlcance(GuardarElementoAlcanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->agregarElementoAlcance($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Elemento de alcance añadido.');
    }

    public function quitarElementoAlcance(Proyecto $proyecto, int $indice, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->quitarElementoAlcance($gerente, $proyecto, $indice);

        return to_route('proyectos.planificacion.show', $proyecto)->with('aviso', 'Elemento de alcance eliminado.');
    }

    public function agregarActividadCronograma(GuardarActividadCronogramaRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->agregarActividadCronograma($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Actividad añadida al cronograma.');
    }

    public function quitarActividadCronograma(Proyecto $proyecto, int $indice, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->quitarActividadCronograma($gerente, $proyecto, $indice);

        return to_route('proyectos.planificacion.show', $proyecto)->with('aviso', 'Actividad eliminada del cronograma.');
    }

    public function agregarPartidaCosto(GuardarPartidaCostoRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->agregarPartidaCosto($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Partida añadida al presupuesto.');
    }

    public function quitarPartidaCosto(Proyecto $proyecto, int $indice, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->planificacion->quitarPartidaCosto($gerente, $proyecto, $indice);

        return to_route('proyectos.planificacion.show', $proyecto)->with('aviso', 'Partida eliminada del presupuesto.');
    }

    public function aprobarLineasBase(Proyecto $proyecto, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->planificacion->aprobarTodasLasLineasBase($aprobador, $proyecto);

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', 'Líneas base aprobadas.');
    }

    public function aprobarLineaBase(Proyecto $proyecto, string $tipo, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $tipoEnum = TipoLineaBase::tryFrom($tipo);
        abort_if($tipoEnum === null, 404);

        $this->planificacion->aprobarLineaBase($aprobador, $proyecto, $tipoEnum);

        return to_route('proyectos.planificacion.show', $proyecto)->with('exito', "Línea base de {$tipoEnum->etiqueta()} aprobada.");
    }

    private function lineaBaseParaMostrar(Proyecto $proyecto, TipoLineaBase $tipo): ?LineaBase
    {
        return LineaBase::vigenteDe($proyecto->id, $tipo)
            ?? LineaBase::query()
                ->where('proyecto_id', $proyecto->id)
                ->where('tipo', $tipo->value)
                ->orderByDesc('version')
                ->first();
    }
}
