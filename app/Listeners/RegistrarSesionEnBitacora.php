<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\AccionAuditoria;
use App\Models\Usuario;
use App\Services\Auditoria;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Deja en la bitácora los inicios y cierres de sesión y los restablecimientos de
 * contraseña, con el propio usuario como autor (spec 002, FR-023; research R5).
 * Laravel lo descubre solo por los tipos de cada método `handle*`.
 */
final class RegistrarSesionEnBitacora
{
    public function __construct(private readonly Auditoria $auditoria) {}

    public function handleLogin(Login $evento): void
    {
        $this->registrar(AccionAuditoria::InicioSesion, $evento->user);
    }

    public function handleLogout(Logout $evento): void
    {
        $this->registrar(AccionAuditoria::CierreSesion, $evento->user);
    }

    public function handlePasswordReset(PasswordReset $evento): void
    {
        $this->registrar(AccionAuditoria::RestablecimientoContrasena, $evento->user);
    }

    private function registrar(AccionAuditoria $accion, mixed $usuario): void
    {
        if (! $usuario instanceof Usuario) {
            return;
        }

        $this->auditoria->registrar($accion, 'usuario', $usuario->id, autor: $usuario);
    }
}
