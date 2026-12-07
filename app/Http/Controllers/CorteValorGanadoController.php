<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ValorGanado;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Corte de valor ganado del día (spec 007, CU-24). La ruta exige `update`.
 */
final class CorteValorGanadoController extends Controller
{
    public function __construct(private readonly ValorGanado $valorGanado) {}

    public function store(Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->valorGanado->tomarCorte($gerente, $proyecto);

        return to_route('proyectos.seguimiento', $proyecto)->with('exito', 'Corte de valor ganado de hoy guardado.');
    }
}
