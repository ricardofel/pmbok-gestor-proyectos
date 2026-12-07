<?php

use App\Http\Middleware\AsegurarUsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['activo' => AsegurarUsuarioActivo::class]);
        // Al cambiar la contraseña, las demás sesiones abiertas de ese usuario dejan de valer.
        $middleware->authenticateSessions();
        // Fuera de local y de las pruebas, solo se aceptan peticiones dirigidas al host de APP_URL.
        $middleware->trustHosts();
        $middleware->redirectGuestsTo(fn (): string => route('sesion.crear'));
        $middleware->redirectUsersTo(fn (): string => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
