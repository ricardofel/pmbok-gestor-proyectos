<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Http\Requests\Cierre\GuardarInformeFinalRequest;
use App\Http\Requests\Cierre\GuardarLeccionRequest;
use App\Http\Requests\Proyectos\DecidirAvanceRequest;
use App\Http\Requests\Proyectos\ProponerAvanceRequest;
use App\Models\LeccionAprendida;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\CierreDelProyecto;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Pantalla y acciones de la fase de Cierre: conformidad, lecciones, informe final y archivo (spec 009).
 */
final class CierreDelProyectoController extends Controller
{
    public function __construct(private readonly CierreDelProyecto $cierre) {}

    public function show(Proyecto $proyecto, #[CurrentUser] Usuario $usuario): View
    {
        $precondiciones = $this->cierre->verificarPrecondiciones($proyecto);
        $resumen = $this->cierre->resumenFrenteALineaBase($proyecto);
        $lecciones = $proyecto->lecciones()->orderByDesc('fecha')->get();
        // Solo las lecciones de los proyectos que la persona puede ver (aislamiento, ADR-003).
        $visibles = Proyecto::query()->where('gerente_id', $usuario->id)->pluck('id')
            ->merge(Membresia::query()->where('usuario_id', $usuario->id)->pluck('proyecto_id'))
            ->all();
        $otrasLecciones = LeccionAprendida::query()
            ->with('proyecto')
            ->where('proyecto_id', '!=', $proyecto->id)
            ->when(! $usuario->esSuperadmin(), fn ($consulta) => $consulta->whereIn('proyecto_id', $visibles))
            ->orderByDesc('fecha')
            ->limit(10)
            ->get();

        return view('proyectos.cierre', [
            'proyecto' => $proyecto,
            'precondiciones' => $precondiciones,
            'resumen' => $resumen,
            'lecciones' => $lecciones,
            'otrasLecciones' => $otrasLecciones,
            'informe' => $proyecto->informe_final,
            'enCierre' => $proyecto->fase_actual === Fase::Cierre,
            'editable' => $proyecto->fase_actual === Fase::Cierre && $proyecto->estado === EstadoProyecto::EnCurso,
            'esperandoAprobacion' => $proyecto->fase_actual === Fase::Cierre && $proyecto->estado === EstadoProyecto::PendienteAprobacion,
        ]);
    }

    public function confirmarConformidad(Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->cierre->confirmarConformidad($gerente, $proyecto);

        return to_route('proyectos.cierre.show', $proyecto)->with('exito', 'Conformidad del cliente verificada.');
    }

    public function registrarLeccion(GuardarLeccionRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->cierre->registrarLeccion($gerente, $proyecto, $peticion->string('descripcion')->trim()->value());

        return to_route('proyectos.cierre.show', $proyecto)->with('exito', 'Lección aprendida registrada.');
    }

    public function quitarLeccion(Proyecto $proyecto, LeccionAprendida $leccion, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        abort_unless($leccion->proyecto_id === $proyecto->id, 404);
        $this->cierre->quitarLeccion($gerente, $proyecto, $leccion);

        return to_route('proyectos.cierre.show', $proyecto)->with('aviso', 'Lección aprendida eliminada.');
    }

    public function guardarInforme(GuardarInformeFinalRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->cierre->guardarInformeFinal($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.cierre.show', $proyecto)->with('exito', 'Informe final guardado.');
    }

    public function proponerCierre(ProponerAvanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->cierre->proponerCierre($gerente, $proyecto, $peticion->comentario());

        return to_route('proyectos.cierre.show', $proyecto)->with('aviso', 'Cierre propuesto. Ahora debe aprobarlo un Aprobador.');
    }

    public function aprobarCierre(DecidirAvanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->cierre->aprobarCierre($aprobador, $proyecto, $peticion->string('comentario')->trim()->value());

        return to_route('proyectos.cierre.show', $proyecto)->with('exito', 'Cierre aprobado. El proyecto queda archivado en solo lectura.');
    }
}
