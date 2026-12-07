<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Solicitudes de cambio sobre las líneas base (spec 007, CU-25 y CU-26): el gerente
 * propone y un Aprobador decide; al aprobar nace la versión siguiente (research R5).
 *
 * @phpstan-import-type Snapshot from LineaBase
 */
final class ControlDeCambios
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * Solicitudes de la más reciente a la más antigua.
     *
     * @return Collection<int, SolicitudCambio>
     */
    public function solicitudes(Proyecto $proyecto): Collection
    {
        return $proyecto->solicitudesCambio()->orderByDesc('fecha')->get();
    }

    /**
     * Versiones de cada tipo de línea base, de la más reciente a la más antigua (FR-010).
     *
     * @return array<string, Collection<int, LineaBase>>
     */
    public function versiones(Proyecto $proyecto): array
    {
        $lineas = $proyecto->lineasBase()->whereNotNull('fecha_aprobacion')->orderByDesc('version')->get();

        $versiones = [];
        foreach (TipoLineaBase::cases() as $tipo) {
            $versiones[$tipo->value] = $lineas->filter(fn (LineaBase $linea): bool => $linea->tipo === $tipo)->values();
        }

        return $versiones;
    }

    /**
     * @param  array{tipo_linea_base: TipoLineaBase, descripcion: string, justificacion: string, analisis_impacto: string, snapshot: Snapshot}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite o el tipo no tiene versión vigente
     */
    public function proponer(Usuario $gerente, Proyecto $proyecto, array $datos): SolicitudCambio
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->fase->asegurar($proyecto);
        $tipo = $datos['tipo_linea_base'];
        $vigente = LineaBase::vigenteDe($proyecto->id, $tipo);

        if ($vigente === null) {
            throw ValidationException::withMessages([
                'tipo_linea_base' => 'La línea base de '.mb_strtolower($tipo->etiqueta()).' todavía no está aprobada: no hay nada que cambiar.',
            ]);
        }

        $solicitud = $proyecto->solicitudesCambio()->create([
            'solicitante_id' => $gerente->id,
            'descripcion' => $datos['descripcion'],
            'justificacion' => $datos['justificacion'],
            'analisis_impacto' => $datos['analisis_impacto'],
            'tipo_linea_base' => $tipo,
            'snapshot_propuesto' => $datos['snapshot'],
            'estado' => EstadoSolicitudCambio::Propuesta,
            'fecha' => CarbonImmutable::now(),
        ]);

        $this->auditoria->registrar(AccionAuditoria::PropuestaCambio, 'solicitud_cambio', $solicitud->id, null, [
            'tipo' => $tipo->value,
            'descripcion' => $solicitud->descripcion,
            'version_vigente' => $vigente->version,
        ], $gerente);

        return $solicitud;
    }

    /**
     * Aprueba la solicitud y crea la versión siguiente, que pasa a ser la vigente; la
     * anterior queda como estaba, sin vigencia (FR-009).
     *
     * @throws AuthorizationException si no es un Aprobador del proyecto distinto del gerente
     * @throws ValidationException si la fase no lo admite o la solicitud ya se decidió
     */
    public function aprobar(Usuario $aprobador, Proyecto $proyecto, SolicitudCambio $solicitud): LineaBase
    {
        $this->asegurarDecision($aprobador, $proyecto);
        $this->decidir($aprobador, $solicitud, EstadoSolicitudCambio::Aprobada, null);

        $tipo = $solicitud->tipo_linea_base;
        $anterior = LineaBase::vigenteDe($proyecto->id, $tipo);
        $nueva = $proyecto->lineasBase()->create([
            'tipo' => $tipo,
            'version' => 1 + (int) $proyecto->lineasBase()->where('tipo', $tipo->value)->max('version'),
            'vigente' => true,
            'fecha_aprobacion' => CarbonImmutable::now(),
            'solicitud_cambio_id' => $solicitud->id,
            'snapshot' => $solicitud->snapshot_propuesto,
        ]);
        $anterior?->update(['vigente' => false]);
        $solicitud->update(['linea_base_id' => $nueva->id]);

        $this->auditoria->registrar(
            AccionAuditoria::AprobacionCambio,
            'solicitud_cambio',
            $solicitud->id,
            ['tipo' => $tipo->value, 'version' => $anterior?->version],
            ['tipo' => $tipo->value, 'version' => $nueva->version],
            $aprobador,
        );

        $this->completarSiNoQuedan($aprobador, $proyecto);

        return $nueva;
    }

    /**
     * @throws AuthorizationException si no es un Aprobador del proyecto distinto del gerente
     * @throws ValidationException si la fase no lo admite o la solicitud ya se decidió
     */
    public function rechazar(Usuario $aprobador, Proyecto $proyecto, SolicitudCambio $solicitud, string $motivo): void
    {
        $this->asegurarDecision($aprobador, $proyecto);
        $this->decidir($aprobador, $solicitud, EstadoSolicitudCambio::Rechazada, $motivo);

        $this->auditoria->registrar(AccionAuditoria::RechazoCambio, 'solicitud_cambio', $solicitud->id, null, [
            'tipo' => $solicitud->tipo_linea_base->value,
            'motivo' => $motivo,
        ], $aprobador);

        $this->completarSiNoQuedan($aprobador, $proyecto);
    }

    private function asegurarDecision(Usuario $aprobador, Proyecto $proyecto): void
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->fase->asegurar($proyecto);
    }

    /**
     * Pasa la solicitud de «propuesta» a la decisión solo si nadie la decidió antes: sin
     * transacciones (P-09), la actualización condicional evita una doble decisión.
     *
     * @throws ValidationException si ya estaba decidida
     */
    private function decidir(Usuario $aprobador, SolicitudCambio $solicitud, EstadoSolicitudCambio $estado, ?string $motivo): void
    {
        $decididas = SolicitudCambio::query()
            ->whereKey($solicitud->getKey())
            ->where('estado', EstadoSolicitudCambio::Propuesta->value)
            ->update(['estado' => $estado->value, 'resuelta_por' => $aprobador->id, 'motivo_rechazo' => $motivo]);

        if ($decididas === 0) {
            throw ValidationException::withMessages([FaseDeTrabajo::ERROR => 'Esta solicitud ya se decidió.']);
        }

        $solicitud->refresh();
        $solicitud->update(['fecha_resolucion' => CarbonImmutable::now()]);
    }

    private function completarSiNoQuedan(Usuario $autor, Proyecto $proyecto): void
    {
        if ($proyecto->solicitudesCambio()->where('estado', EstadoSolicitudCambio::Propuesta->value)->doesntExist()) {
            $this->fase->completar($autor, $proyecto, 'solicitudes-de-cambio-resueltas');
        }
    }
}
