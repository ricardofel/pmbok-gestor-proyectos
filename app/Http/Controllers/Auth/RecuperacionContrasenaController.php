<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EnviarEnlaceRequest;
use App\Services\RecuperacionDeContrasena;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * «¿Olvidaste tu contraseña?» (spec 002, historia 4): siempre la misma respuesta,
 * tenga cuenta el correo o no.
 */
final class RecuperacionContrasenaController extends Controller
{
    public function __construct(private readonly RecuperacionDeContrasena $recuperacion) {}

    public function create(): View
    {
        return view('auth.recuperar-contrasena');
    }

    public function store(EnviarEnlaceRequest $request): RedirectResponse
    {
        if (! $this->recuperacion->enviarEnlace($request->string('correo')->value())) {
            return back()->withInput()->withErrors(['correo' => __('passwords.throttled')]);
        }

        return back()->with('aviso', __('passwords.sent'));
    }
}
