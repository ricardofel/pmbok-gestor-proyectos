<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoEntregable;
use App\Models\Entregable;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Entregables presentados al cliente y su conformidad (spec 007, CU-22 y CU-23, FR-011).
 */
final class EntregasAlCliente
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * @return Collection<int, Entregable>
     */
    public function delProyecto(Proyecto $proyecto): Collection
    {
        return $proyecto->entregables()->orderBy('created_at')->get();
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite
     */
    public function crear(Usuario $gerente, Proyecto $proyecto, string $nombre): Entregable
    {
        $this->asegurar($gerente, $proyecto);
        $entregable = $proyecto->entregables()->create(['nombre' => $nombre, 'estado' => EstadoEntregable::Pendiente, 'evidencias' => []]);

        $this->auditoria->registrar(AccionAuditoria::AltaEntregable, 'entregable', $entregable->id, null, ['nombre' => $nombre], $gerente);

        return $entregable;
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite o no está pendiente ni rechazado
     */
    public function presentar(Usuario $gerente, Proyecto $proyecto, Entregable $entregable): void
    {
        $this->asegurar($gerente, $proyecto);
        $antes = $entregable->estado->value;
        $this->fase->transitar(
            $entregable,
            [EstadoEntregable::Pendiente, EstadoEntregable::Rechazado],
            ['estado' => EstadoEntregable::Presentado->value],
            'Solo se presenta un entregable pendiente o rechazado.',
        );

        $this->auditoria->registrar(AccionAuditoria::PresentacionEntregable, 'entregable', $entregable->id, ['estado' => $antes], ['estado' => 'presentado'], $gerente);
        $this->fase->completar($gerente, $proyecto, 'entregables-presentados-al-cliente');
    }

    /**
     * Acepta o rechaza el entregable presentado y guarda la evidencia; un rechazo exige motivo.
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite, no está presentado o falta el motivo
     */
    public function registrarConformidad(Usuario $gerente, Proyecto $proyecto, Entregable $entregable, bool $aceptado, ?string $comentario, ?string $motivo): void
    {
        $this->asegurar($gerente, $proyecto);
        $motivo = $aceptado ? null : trim((string) $motivo);
        $sinPresentar = 'Primero hay que presentar el entregable al cliente.';

        if ($entregable->estado !== EstadoEntregable::Presentado) {
            throw ValidationException::withMessages([FaseDeTrabajo::ERROR => $sinPresentar]);
        }

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => 'Indica el motivo del rechazo.']);
        }

        $evidencia = [
            'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
            'usuario_id' => $gerente->id,
            'aceptado' => $aceptado,
            'comentario' => $comentario ?? '',
            'motivo' => $motivo,
            'adjunto' => null,
        ];
        $estado = $aceptado ? EstadoEntregable::Aceptado : EstadoEntregable::Rechazado;
        $this->fase->transitar($entregable, [EstadoEntregable::Presentado], [
            'estado' => $estado->value,
            '$push' => ['evidencias' => $evidencia],
        ], $sinPresentar);

        $this->auditoria->registrar(AccionAuditoria::ConformidadEntregable, 'entregable', $entregable->id, ['estado' => 'presentado'], [
            'estado' => $estado->value,
            'comentario' => $comentario,
            'motivo' => $motivo,
        ], $gerente);
    }

    private function asegurar(Usuario $gerente, Proyecto $proyecto): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->fase->asegurar($proyecto);
    }
}
