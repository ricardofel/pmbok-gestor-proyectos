<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Services\CuadroDeMando;
use App\Services\Indicadores;
use Illuminate\Contracts\View\View;

/**
 * Cuadros de mando básicos (spec 005). Las rutas exigen `verCmi` (gerente asignado o
 * Superadmin, CU-30) y la Gate `ver-cmi-portafolio` (Superadmin, CU-31).
 */
final class CmiController extends Controller
{
    public function __construct(
        private readonly Indicadores $indicadores,
        private readonly CuadroDeMando $cuadro,
    ) {}

    public function proyecto(Proyecto $proyecto): View
    {
        return view('cmi.proyecto', [
            'cmi' => $this->indicadores->deProyecto($proyecto),
            'perspectivas' => $this->cuadro->perspectivas($proyecto),
        ]);
    }

    public function portafolio(): View
    {
        return view('cmi.portafolio', [
            'cmi' => $this->indicadores->dePortafolio(),
            'ranking' => $this->cuadro->ranking(),
            'presupuesto' => $this->cuadro->presupuesto(),
        ]);
    }
}
