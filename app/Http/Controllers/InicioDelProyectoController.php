<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Nivel;
use App\Http\Requests\Inicio\AprobarActaRequest;
use App\Http\Requests\Inicio\GuardarActaRequest;
use App\Http\Requests\Inicio\GuardarInteresadoRequest;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\InicioDelProyecto;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Pantalla y acciones de la fase de Inicio: acta de constitución e interesados (spec 004).
 */
final class InicioDelProyectoController extends Controller
{
    public function __construct(private readonly InicioDelProyecto $inicio) {}

    public function show(Proyecto $proyecto): View
    {
        $acta = $proyecto->acta;
        $aprobadorActa = ($acta['aprobacion']['usuario_id'] ?? null)
            ? Usuario::query()->find($acta['aprobacion']['usuario_id'])
            : null;

        $cuadrantes = [
            'alto_alto' => ['titulo' => 'Poder alto · Interés alto', 'guia' => 'Gestionar de cerca', 'personas' => []],
            'alto_bajo' => ['titulo' => 'Poder alto · Interés bajo', 'guia' => 'Mantener satisfecho', 'personas' => []],
            'bajo_alto' => ['titulo' => 'Poder bajo · Interés alto', 'guia' => 'Mantener informado', 'personas' => []],
            'bajo_bajo' => ['titulo' => 'Poder bajo · Interés bajo', 'guia' => 'Monitorear', 'personas' => []],
        ];

        foreach ($proyecto->interesados as $interesado) {
            $clave = $interesado['poder'].'_'.$interesado['interes'];
            if (isset($cuadrantes[$clave])) {
                $cuadrantes[$clave]['personas'][] = $interesado;
            }
        }

        return view('proyectos.inicio', [
            'proyecto' => $proyecto,
            'acta' => $acta,
            'aprobadorActa' => $aprobadorActa,
            'interesados' => $proyecto->interesados,
            'cuadrantes' => $cuadrantes,
            'niveles' => Nivel::cases(),
            'editable' => $proyecto->fase_actual === Fase::Inicio && $proyecto->estado === EstadoProyecto::EnCurso,
        ]);
    }

    public function guardarActa(GuardarActaRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->inicio->guardarActa($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.inicio.show', $proyecto)->with('exito', 'Acta de constitución guardada.');
    }

    public function aprobarActa(AprobarActaRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->inicio->aprobarActa($aprobador, $proyecto, $peticion->string('comentario')->trim()->value());

        return to_route('proyectos.inicio.show', $proyecto)->with('exito', 'Acta de constitución aprobada.');
    }

    public function agregarInteresado(GuardarInteresadoRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->inicio->agregarInteresado($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.inicio.show', $proyecto)->with('exito', 'Interesado registrado.');
    }

    public function actualizarInteresado(
        GuardarInteresadoRequest $peticion,
        Proyecto $proyecto,
        string $interesado,
        #[CurrentUser] Usuario $gerente,
    ): RedirectResponse {
        $encontrado = $this->inicio->actualizarInteresado($gerente, $proyecto, $interesado, $peticion->datos());
        abort_unless($encontrado, 404);

        return to_route('proyectos.inicio.show', $proyecto)->with('exito', 'Interesado actualizado.');
    }

    public function quitarInteresado(Proyecto $proyecto, string $interesado, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $encontrado = $this->inicio->quitarInteresado($gerente, $proyecto, $interesado);
        abort_unless($encontrado, 404);

        return to_route('proyectos.inicio.show', $proyecto)->with('aviso', 'Interesado eliminado.');
    }
}
