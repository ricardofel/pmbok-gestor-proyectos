<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Services\EntregasAlCliente;
use App\Services\FaseDeTrabajo;
use App\Services\IncidentesYRiesgos;
use App\Services\Tareas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Pantalla de la Ejecución (spec 007, research R7): tablero de tareas con horas,
 * entregables con la conformidad del cliente e incidentes. La ruta exige `view`.
 */
final class EjecucionController extends Controller
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Tareas $tareas,
        private readonly EntregasAlCliente $entregas,
        private readonly IncidentesYRiesgos $incidentes,
    ) {}

    public function show(Proyecto $proyecto): View
    {
        $puedeEditar = Gate::allows('update', $proyecto) && $this->fase->admiteCambios($proyecto);

        return view('ejecucion.show', [
            'proyecto' => $proyecto,
            'admiteCambios' => $this->fase->admiteCambios($proyecto),
            'puedeEditar' => $puedeEditar,
            'tablero' => $this->tareas->tablero($proyecto),
            'responsables' => $this->tareas->responsablesPosibles($proyecto),
            'entregables' => $this->entregas->delProyecto($proyecto),
            'incidentes' => $this->incidentes->incidentes($proyecto),
        ]);
    }
}
