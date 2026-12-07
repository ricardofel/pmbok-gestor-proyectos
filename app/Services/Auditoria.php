<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Factory as Autenticacion;

/**
 * Bitácora de auditoría (componente `svc-auditoria`, RQ-02): quién hizo qué, sobre
 * qué registro, cuándo, y los valores anterior y nuevo. Lo usan todas las specs.
 */
final class Auditoria
{
    /**
     * Campos que nunca llegan a la bitácora (spec 002, FR-024).
     */
    private const CAMPOS_PROHIBIDOS = ['password', 'password_confirmation', 'remember_token', 'token'];

    public function __construct(private readonly Autenticacion $autenticacion) {}

    /**
     * Sin autor indicado, el autor es el usuario con sesión; sin sesión (consola), el sistema.
     *
     * @param  array<string, mixed>|null  $valorAnterior
     * @param  array<string, mixed>|null  $valorNuevo
     */
    public function registrar(
        AccionAuditoria $accion,
        string $entidad,
        ?string $entidadId,
        ?array $valorAnterior = null,
        ?array $valorNuevo = null,
        ?Usuario $autor = null,
    ): RegistroAuditoria {
        $autor ??= $this->usuarioConSesion();

        return RegistroAuditoria::create([
            'usuario_id' => $autor?->id,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'fecha' => CarbonImmutable::now(),
            'valor_anterior' => $this->sinCamposProhibidos($valorAnterior),
            'valor_nuevo' => $this->sinCamposProhibidos($valorNuevo),
        ]);
    }

    private function usuarioConSesion(): ?Usuario
    {
        $usuario = $this->autenticacion->guard()->user();

        return $usuario instanceof Usuario ? $usuario : null;
    }

    /**
     * @param  array<string, mixed>|null  $valores
     * @return array<string, mixed>|null
     */
    private function sinCamposProhibidos(?array $valores): ?array
    {
        if ($valores === null) {
            return null;
        }

        return array_diff_key($valores, array_flip(self::CAMPOS_PROHIBIDOS));
    }
}
