<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\ConformidadRequest;
use App\Http\Requests\Ejecucion\GuardarEntregableRequest;
use App\Models\Entregable;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\EntregasAlCliente;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Entregables para el cliente y su conformidad (spec 007, CU-22 y CU-23). Las rutas exigen `update`.
 */
final class EntregableController extends Controller
{
    public function __construct(private readonly EntregasAlCliente $entregas) {}

    public function store(GuardarEntregableRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $entregable = $this->entregas->crear($gerente, $proyecto, $peticion->nombre());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "Entregable «{$entregable->nombre}» registrado.");
    }

    public function presentar(Proyecto $proyecto, Entregable $entregable, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $entregable);
        $this->entregas->presentar($gerente, $proyecto, $entregable);

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "«{$entregable->nombre}» presentado al cliente.");
    }

    public function conformidad(ConformidadRequest $peticion, Proyecto $proyecto, Entregable $entregable, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $entregable);
        $this->entregas->registrarConformidad($gerente, $proyecto, $entregable, $peticion->aceptado(), $peticion->comentario(), $peticion->motivo());

        return to_route('proyectos.ejecucion', $proyecto)->with('exito', "Conformidad registrada: «{$entregable->nombre}» queda {$entregable->estado->etiqueta()}.");
    }
}
