<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\Usuario;

/**
 * Altas y cambios de usuarios con su registro en la bitácora (spec 002, historia 3;
 * research R5). La contraseña nunca entra en los valores registrados (FR-024).
 */
final class GestionDeUsuarios
{
    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * El primer Superadmin de un sistema vacío, desde la consola (research R9).
     */
    public function crearSuperadmin(string $nombre, string $correo, string $password): Usuario
    {
        $usuario = Usuario::create([
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $password,
            'rol' => Rol::Superadmin,
            'activo' => true,
        ]);

        $this->auditoria->registrar(AccionAuditoria::Alta, 'usuario', $usuario->id, null, $this->valoresRegistrables($usuario));

        return $usuario;
    }

    /**
     * @return array{nombre: string, correo: string, rol: string|null, activo: bool}
     */
    private function valoresRegistrables(Usuario $usuario): array
    {
        return [
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol?->value,
            'activo' => $usuario->activo,
        ];
    }
}
