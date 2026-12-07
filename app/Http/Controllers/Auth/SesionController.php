<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IniciarSesionRequest;
use App\Services\Sesion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Iniciar y cerrar sesión (spec 002, historia 1; contrato rutas-y-permisos).
 */
final class SesionController extends Controller
{
    public function create(): View
    {
        return view('auth.iniciar-sesion');
    }

    public function store(IniciarSesionRequest $request): RedirectResponse
    {
        $request->autenticar();
        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    public function destroy(Request $request, Sesion $sesion): RedirectResponse
    {
        $sesion->cerrar($request);

        return redirect()->route('sesion.crear');
    }
}
