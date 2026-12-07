<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudCambio;
use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use App\Services\ContenidoDeLineaBase;
use App\Services\ControlDeCambios;
use App\Services\FaseDeTrabajo;
use App\Services\IncidentesYRiesgos;
use App\Services\ValorGanado;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Pantalla del Seguimiento y control (spec 007, research R7): valor ganado, solicitudes de
 * cambio, versiones de las líneas base y riesgos. La ruta exige `view`.
 */
final class SeguimientoController extends Controller
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly ValorGanado $valorGanado,
        private readonly ControlDeCambios $cambios,
        private readonly ContenidoDeLineaBase $contenido,
        private readonly IncidentesYRiesgos $riesgos,
    ) {}

    public function show(Proyecto $proyecto): View
    {
        $admiteCambios = $this->fase->admiteCambios($proyecto);
        $solicitudes = $this->cambios->solicitudes($proyecto);
        $versiones = $this->cambios->versiones($proyecto);
        $personas = $solicitudes->pluck('solicitante_id')->merge($solicitudes->pluck('resuelta_por'))->filter()->unique()->values()->all();

        return view('seguimiento.show', [
            'proyecto' => $proyecto,
            'admiteCambios' => $admiteCambios,
            'puedeEditar' => Gate::allows('update', $proyecto) && $admiteCambios,
            'puedeAprobar' => Gate::allows('aprobar', $proyecto) && $admiteCambios,
            'cortes' => $this->valorGanado->historial($proyecto),
            'valorGanado' => $this->valorGanado,
            'solicitudes' => $solicitudes,
            'versiones' => $versiones,
            'nombres' => Usuario::query()->whereIn('id', $personas)->pluck('nombre', 'id')->all(),
            'contenidoVigente' => $this->contenidoVigente($versiones),
            'contenidoPropuesto' => $solicitudes->mapWithKeys(fn (SolicitudCambio $solicitud): array => [
                $solicitud->id => $this->contenido->aTexto($solicitud->tipo_linea_base, $solicitud->snapshot_propuesto),
            ])->all(),
            'tiposConPendiente' => $solicitudes
                ->filter(fn (SolicitudCambio $solicitud): bool => $solicitud->estado === EstadoSolicitudCambio::Propuesta)
                ->map(fn (SolicitudCambio $solicitud): string => $solicitud->tipo_linea_base->value)
                ->unique()->values()->all(),
            'formatos' => collect(TipoLineaBase::cases())->mapWithKeys(fn (TipoLineaBase $tipo): array => [$tipo->value => $this->contenido->formato($tipo)])->all(),
            'riesgos' => $this->riesgos->riesgos($proyecto),
        ]);
    }

    /**
     * Texto de la versión vigente de cada tipo, para empezar la propuesta desde ella (research R4).
     *
     * @param  array<string, Collection<int, LineaBase>>  $versiones
     * @return array<string, string>
     */
    private function contenidoVigente(array $versiones): array
    {
        $textos = [];
        foreach (TipoLineaBase::cases() as $tipo) {
            $vigente = $versiones[$tipo->value]->firstWhere('vigente', true);

            if ($vigente !== null) {
                $textos[$tipo->value] = $this->contenido->aTexto($tipo, $vigente->snapshot);
            }
        }

        return $textos;
    }
}
