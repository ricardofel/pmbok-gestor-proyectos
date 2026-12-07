<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Pantalla de inicio provisional tras entrar (spec 002, research R11): el panel de
 * proyectos llega con la spec 003.
 */
final class InicioController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('inicio', ['usuario' => $request->user()]);
    }
}
