<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Proyectos\DecidirAvanceRequest;
use App\Http\Requests\Proyectos\MarcarEntregableRequest;
use App\Http\Requests\Proyectos\ProponerAvanceRequest;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\Fases;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Entregables obligatorios y avance de fase (spec 003, CU-10 a CU-12). Las rutas exigen
 * `update` (gerente) o `aprobar` (Aprobador); las reglas están en App\Services\Fases.
 */
final class AvanceDeFaseController extends Controller
{
    public function __construct(private readonly Fases $fases) {}

    public function marcar(MarcarEntregableRequest $peticion, Proyecto $proyecto, string $clave, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        if (in_array($clave, Fases::ENTREGABLES_AUTOMATICOS, true)) {
            return to_route('proyectos.show', $proyecto)->with('error', 'Este entregable se completa solo desde la pantalla de su fase.');
        }

        $completado = $peticion->boolean('completado');
        $this->fases->marcarEntregable($gerente, $proyecto, $clave, $completado);

        return to_route('proyectos.show', $proyecto)
            ->with('aviso', $completado ? 'Entregable marcado como completado.' : 'Entregable marcado como pendiente.');
    }

    public function proponer(ProponerAvanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $gerente): RedirectResponse
    {
        $this->fases->proponerAvance($gerente, $proyecto, $peticion->comentario());

        return to_route('proyectos.show', $proyecto)->with('aviso', 'Avance propuesto. Ahora debe decidirlo un Aprobador.');
    }

    public function aprobar(DecidirAvanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->fases->aprobarAvance($aprobador, $proyecto, $peticion->string('comentario')->value());

        $aviso = $proyecto->estaArchivado()
            ? 'Cierre aprobado. El proyecto queda archivado.'
            : 'Avance aprobado. El proyecto está en '.$proyecto->fase_actual->etiqueta().'.';

        return to_route('proyectos.show', $proyecto)->with('aviso', $aviso);
    }

    public function rechazar(DecidirAvanceRequest $peticion, Proyecto $proyecto, #[CurrentUser] Usuario $aprobador): RedirectResponse
    {
        $this->fases->rechazarAvance($aprobador, $proyecto, $peticion->string('comentario')->value());

        return to_route('proyectos.show', $proyecto)->with('aviso', 'Avance rechazado. El proyecto sigue en la misma fase.');
    }
}
