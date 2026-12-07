<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\CambiarEstadoRiesgoRequest;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\Usuario;
use App\Services\IncidentesYRiesgos;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Seguimiento del estado de los riesgos (spec 007, FR-013). La ruta exige `update`.
 */
final class RiesgoController extends Controller
{
    public function __construct(private readonly IncidentesYRiesgos $servicio) {}

    public function estado(CambiarEstadoRiesgoRequest $peticion, Proyecto $proyecto, Riesgo $riesgo, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $riesgo);
        $this->servicio->cambiarEstadoRiesgo($gerente, $proyecto, $riesgo, $peticion->estado());

        return to_route('proyectos.seguimiento', $proyecto)->with('exito', "Riesgo {$peticion->estado()->etiqueta()}.");
    }
}
