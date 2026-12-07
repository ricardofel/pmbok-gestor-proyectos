<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RestablecerContrasenaRequest;
use App\Services\RecuperacionDeContrasena;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Elegir la contraseña con el enlace del correo (spec 002, historias 3 y 4).
 */
final class RestablecimientoContrasenaController extends Controller
{
    public function __construct(private readonly RecuperacionDeContrasena $recuperacion) {}

    public function create(Request $request, string $token): View
    {
        return view('auth.restablecer-contrasena', [
            'token' => $token,
            'correo' => $request->string('correo')->value(),
        ]);
    }

    public function store(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $restablecida = $this->recuperacion->restablecer(
            $request->string('correo')->value(),
            $request->string('token')->value(),
            $request->string('password')->value(),
        );

        if (! $restablecida) {
            return back()->withInput($request->only('correo'))->withErrors(['correo' => __('passwords.token')]);
        }

        return redirect()->route('sesion.crear')->with('aviso', __('passwords.reset'));
    }
}
