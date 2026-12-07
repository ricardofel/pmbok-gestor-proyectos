<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Proyectos\CambiarPapelRequest;
use App\Http\Requests\Proyectos\GuardarMembresiaRequest;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\EquipoDelProyecto;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Equipo del proyecto (spec 003, CU-39). Las rutas exigen `update` sobre el proyecto.
 */
final class MembresiaController extends Controller
{
    public function __construct(private readonly EquipoDelProyecto $equipo) {}

    public function store(GuardarMembresiaRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $persona = $peticion->persona();
        abort_if($persona === null, 422);

        $this->equipo->agregar($gerente, $proyecto, $persona, $peticion->rolElegido());

        return to_route('proyectos.show', $proyecto)->with('aviso', "{$persona->nombre} forma parte del equipo.");
    }

    public function update(CambiarPapelRequest $peticion, Proyecto $proyecto, Membresia $membresia, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDelProyecto($proyecto, $membresia);
        $this->equipo->cambiarRol($gerente, $membresia, $peticion->rolElegido());

        return to_route('proyectos.show', $proyecto)->with('aviso', 'Papel actualizado.');
    }

    public function destroy(Proyecto $proyecto, Membresia $membresia, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->asegurarQueEsDelProyecto($proyecto, $membresia);
        $this->equipo->quitar($gerente, $membresia);

        return to_route('proyectos.show', $proyecto)->with('aviso', 'La persona ya no forma parte del equipo.');
    }

    /**
     * Una membresía de otro proyecto en la URL da 404 (contrato rutas-y-permisos).
     */
    private function asegurarQueEsDelProyecto(Proyecto $proyecto, Membresia $membresia): void
    {
        abort_unless($membresia->proyecto_id === $proyecto->id, 404);
    }
}
