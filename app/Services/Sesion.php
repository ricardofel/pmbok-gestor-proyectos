<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Auth\Factory as Autenticacion;
use Illuminate\Http\Request;

/**
 * Cierre de sesión completo: lo usan «Cerrar sesión» y la expulsión de un usuario
 * desactivado con la sesión abierta (spec 002, FR-005 y FR-006).
 */
final class Sesion
{
    public function __construct(private readonly Autenticacion $autenticacion) {}

    public function cerrar(Request $request): void
    {
        $this->autenticacion->guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
