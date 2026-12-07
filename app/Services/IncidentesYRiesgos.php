<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoIncidente;
use App\Enums\EstadoRiesgo;
use App\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Incidentes de la ejecución (CU-21) y seguimiento del estado de los riesgos (spec 007,
 * FR-012 y FR-013). Los riesgos los registra la planificación (spec 004).
 */
final class IncidentesYRiesgos
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * Incidentes abiertos primero y, dentro, los más recientes primero.
     *
     * @return Collection<int, Incidente>
     */
    public function incidentes(Proyecto $proyecto): Collection
    {
        return $proyecto->incidentes()->orderBy('estado')->orderByDesc('created_at')->get();
    }

    /**
     * Riesgos de más a menos severos.
     *
     * @return Collection<int, Riesgo>
     */
    public function riesgos(Proyecto $proyecto): Collection
    {
        return $proyecto->riesgos()->get()->sortByDesc(fn (Riesgo $riesgo): int => $riesgo->severidad())->values();
    }

    /**
     * @param  array{descripcion: string, prioridad: PrioridadIncidente, responsable: string|null}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite
     */
    public function registrarIncidente(Usuario $gerente, Proyecto $proyecto, array $datos): Incidente
    {
        $this->asegurar($gerente, $proyecto);
        $incidente = $proyecto->incidentes()->create([...$datos, 'estado' => EstadoIncidente::Abierto, 'resolucion' => null, 'fecha_resolucion' => null]);

        $this->auditoria->registrar(AccionAuditoria::AltaIncidente, 'incidente', $incidente->id, null, [
            'descripcion' => $datos['descripcion'],
            'prioridad' => $datos['prioridad']->value,
            'responsable' => $datos['responsable'],
        ], $gerente);

        return $incidente;
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite o ya estaba resuelto
     */
    public function resolverIncidente(Usuario $gerente, Proyecto $proyecto, Incidente $incidente, string $resolucion): void
    {
        $this->asegurar($gerente, $proyecto);

        if ($incidente->estado === EstadoIncidente::Resuelto) {
            throw ValidationException::withMessages([FaseDeTrabajo::ERROR => 'El incidente ya está resuelto.']);
        }

        $incidente->update(['estado' => EstadoIncidente::Resuelto, 'resolucion' => $resolucion, 'fecha_resolucion' => CarbonImmutable::now()]);

        $this->auditoria->registrar(AccionAuditoria::ResolucionIncidente, 'incidente', $incidente->id, ['estado' => 'abierto'], [
            'estado' => 'resuelto',
            'resolucion' => $resolucion,
        ], $gerente);
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite
     */
    public function cambiarEstadoRiesgo(Usuario $gerente, Proyecto $proyecto, Riesgo $riesgo, EstadoRiesgo $estado): void
    {
        $this->asegurar($gerente, $proyecto);
        $antes = $riesgo->estado->value;
        $riesgo->update(['estado' => $estado]);

        $this->auditoria->registrar(AccionAuditoria::CambioEstadoRiesgo, 'riesgo', $riesgo->id, ['estado' => $antes], ['estado' => $estado->value], $gerente);
    }

    private function asegurar(Usuario $gerente, Proyecto $proyecto): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->fase->asegurar($proyecto);
    }
}
