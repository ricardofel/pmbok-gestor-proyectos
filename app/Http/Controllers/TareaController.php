<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\GuardarTareaRequest;
use App\Http\Requests\Ejecucion\MoverTareaRequest;
use App\Http\Requests\Ejecucion\RegistrarHorasRequest;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Tareas;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Tareas del Kanban y registro de horas (spec 007, CU-19 y CU-20). Las rutas exigen `update`.
 */
final class TareaController extends Controller
{
    public function __construct(private readonly Tareas $tareas) {}

    public function store(GuardarTareaRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $tarea = $this->tareas->crear($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "Tarea «{$tarea->titulo}» creada.");
    }

    public function mover(MoverTareaRequest $peticion, Proyecto $proyecto, Tarea $tarea, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $tarea);
        $this->tareas->mover($gerente, $proyecto, $tarea, $peticion->estado(), $peticion->avance());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "«{$tarea->titulo}» está en {$tarea->estado->etiqueta()} ({$tarea->avance} %).");
    }

    public function horas(RegistrarHorasRequest $peticion, Proyecto $proyecto, Tarea $tarea, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $tarea);
        $this->tareas->registrarHoras($gerente, $proyecto, $tarea, $peticion->datos());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "Horas registradas en «{$tarea->titulo}».");
    }
}
