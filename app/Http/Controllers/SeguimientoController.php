<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Services\FaseDeTrabajo;
use App\Services\ValorGanado;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Pantalla del Seguimiento y control (spec 007, research R7): valor ganado, solicitudes de
 * cambio, versiones de las líneas base y riesgos. La ruta exige `view`.
 */
final class SeguimientoController extends Controller
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly ValorGanado $valorGanado,
    ) {}

    public function show(Proyecto $proyecto): View
    {
        return view('seguimiento.show', [
            'proyecto' => $proyecto,
            'admiteCambios' => $this->fase->admiteCambios($proyecto),
            'puedeEditar' => Gate::allows('update', $proyecto) && $this->fase->admiteCambios($proyecto),
            'cortes' => $this->valorGanado->historial($proyecto),
            'valorGanado' => $this->valorGanado,
        ]);
    }
}
