<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\ProponerCambioRequest;
use App\Http\Requests\Ejecucion\RechazarCambioRequest;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use App\Services\ContenidoDeLineaBase;
use App\Services\ControlDeCambios;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Solicitudes de cambio (spec 007, CU-25 y CU-26): proponer exige `update`; aprobar y
 * rechazar, `aprobar`.
 */
final class SolicitudCambioController extends Controller
{
    public function __construct(
        private readonly ControlDeCambios $cambios,
        private readonly ContenidoDeLineaBase $contenido,
    ) {}

    public function store(ProponerCambioRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $tipo = $peticion->tipo();

        $this->cambios->proponer($gerente, $proyecto, [
            ...$peticion->textos(),
            'tipo_linea_base' => $tipo,
            'snapshot' => $this->contenido->desdeTexto($tipo, $peticion->contenido()),
        ]);

        return to_route('proyectos.seguimiento', $proyecto)->with('exito', 'Solicitud de cambio propuesta: falta la decisión de un Aprobador.');
    }

    public function aprobar(Proyecto $proyecto, SolicitudCambio $solicitud, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $solicitud);
        $version = $this->cambios->aprobar($aprobador, $proyecto, $solicitud);

        return to_route('proyectos.seguimiento', $proyecto)
            ->with('exito', "Cambio aprobado: la línea base de {$this->nombre($solicitud)} está en su versión {$version->version}.");
    }

    public function rechazar(RechazarCambioRequest $peticion, Proyecto $proyecto, SolicitudCambio $solicitud, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->asegurarQueEsDe($proyecto, $solicitud);
        $this->cambios->rechazar($aprobador, $proyecto, $solicitud, $peticion->motivo());

        return to_route('proyectos.seguimiento', $proyecto)->with('exito', 'Cambio rechazado: la línea base no cambia.');
    }

    private function nombre(SolicitudCambio $solicitud): string
    {
        return mb_strtolower($solicitud->tipo_linea_base->etiqueta());
    }
}
