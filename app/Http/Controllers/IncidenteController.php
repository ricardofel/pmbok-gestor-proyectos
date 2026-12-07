<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\GuardarIncidenteRequest;
use App\Http\Requests\Ejecucion\ResolverIncidenteRequest;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\IncidentesYRiesgos;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Incidentes de la ejecución (spec 007, CU-21). Las rutas exigen `update`.
 */
final class IncidenteController extends Controller
{
    public function __construct(private readonly IncidentesYRiesgos $servicio) {}

    public function store(GuardarIncidenteRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->servicio->registrarIncidente($gerente, $proyecto, $peticion->datos());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', 'Incidente registrado.');
    }

    public function resolver(ResolverIncidenteRequest $peticion, Proyecto $proyecto, Incidente $incidente, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $incidente);
        $this->servicio->resolverIncidente($gerente, $proyecto, $incidente, $peticion->resolucion());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', 'Incidente resuelto.');
    }
}
