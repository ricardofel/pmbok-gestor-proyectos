<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Usuario;
use App\Services\Sesion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El guard de sesión no vuelve a mirar `activo` tras entrar: si el Superadmin
 * desactiva a alguien con la sesión abierta, su siguiente petición la cierra
 * (spec 002, FR-006; research R12).
 */
final class AsegurarUsuarioActivo
{
    public function __construct(private readonly Sesion $sesion) {}

    /**
     * @param  Closure(Request): Response  $siguiente
     */
    public function handle(Request $request, Closure $siguiente): Response
    {
        $usuario = $request->user();

        if (! $usuario instanceof Usuario || $usuario->activo) {
            return $siguiente($request);
        }

        $this->sesion->cerrar($request);

        return redirect()->route('sesion.crear')
            ->with('aviso', 'Tu cuenta está desactivada. Si crees que es un error, habla con el Superadmin.');
    }
}
