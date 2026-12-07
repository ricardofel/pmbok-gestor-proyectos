<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use Illuminate\Contracts\View\View;

/**
 * Ficha mínima del proyecto para probar el aislamiento (spec 002, historia 2);
 * la spec 003 la completa. La ruta ya exige `can:view,proyecto`.
 */
final class ProyectoController extends Controller
{
    public function show(Proyecto $proyecto): View
    {
        return view('proyectos.show', [
            'proyecto' => $proyecto,
            'gerente' => $proyecto->gerente,
        ]);
    }
}
