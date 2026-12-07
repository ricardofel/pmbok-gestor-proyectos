<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DominioDesempeno;
use App\Enums\Fase;
use App\Http\Requests\Proyectos\GuardarEntregablePlantillaRequest;
use App\Models\Usuario;
use App\Services\PlantillasDeFase;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Entregables obligatorios de cada fase (spec 003, CU-05). Las rutas exigen el Gate
 * `configurar-fases` (Superadmin).
 */
final class PlantillaFaseController extends Controller
{
    public function __construct(private readonly PlantillasDeFase $plantillas) {}

    public function index(): View
    {
        $entregables = [];

        foreach (Fase::cases() as $fase) {
            $entregables[$fase->value] = $this->plantillas->entregablesDe($fase);
        }

        return view('configuracion.fases', [
            'fases' => Fase::cases(),
            'entregables' => $entregables,
            'dominios' => DominioDesempeno::cases(),
        ]);
    }

    public function store(GuardarEntregablePlantillaRequest $peticion, Fase $fase, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $this->plantillas->agregar($autor, $fase, $peticion->string('nombre')->value(), $peticion->dominiosElegidos());

        return to_route('configuracion.fases')->with('aviso', "Entregable añadido a {$fase->etiqueta()}. Lo tendrán los proyectos que empiecen esa fase a partir de ahora.");
    }

    public function destroy(Fase $fase, string $clave, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        abort_unless($this->plantillas->quitar($autor, $fase, $clave), 404);

        return to_route('configuracion.fases')->with('aviso', "Entregable quitado de {$fase->etiqueta()}.");
    }
}
