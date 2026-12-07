<?php

use App\Http\Controllers\Auth\RecuperacionContrasenaController;
use App\Http\Controllers\Auth\RestablecimientoContrasenaController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\InicioController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// La dirección principal lleva al inicio, que pide sesión si no la hay (spec 002, research R11).
Route::redirect('/', '/inicio');

// Acceso sin sesión (spec 002, contrato rutas-y-permisos).
Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])->name('sesion.crear');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])->name('sesion.guardar');

    Route::get('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'create'])->name('contrasena.solicitar');
    Route::post('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'store'])->name('contrasena.enviar');

    Route::get('/restablecer-contrasena/{token}', [RestablecimientoContrasenaController::class, 'create'])->name('contrasena.restablecer');
    Route::post('/restablecer-contrasena', [RestablecimientoContrasenaController::class, 'store'])->name('contrasena.actualizar');
});

// Con sesión de un usuario activo.
Route::middleware(['auth', 'activo'])->group(function (): void {
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('sesion.cerrar');
    Route::get('/inicio', InicioController::class)->name('inicio');
});

// Sin sesión ni cookies: la consultan comprobaciones automáticas cada pocos segundos y no
// deben dejar un archivo de sesión por petición.
Route::get('/estado', EstadoController::class)
    ->name('estado')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ]);
