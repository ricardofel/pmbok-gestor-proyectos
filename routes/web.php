<?php

use App\Http\Controllers\EstadoController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Mientras no exista otra pantalla, la dirección principal lleva a la página de estado (spec 001).
Route::redirect('/', '/estado');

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

// Pantalla de inicio de sesión (spec 017). POST /login, POST /logout y la autenticación
// real son de la spec 002. El nombre «login» es el que usa Laravel para redirigir sin sesión.
Route::view('/login', 'auth.login')->middleware('guest')->name('login');

// Página de muestra de la base visual (spec 017): solo en el entorno local.
Route::get('/muestra', function () {
    abort_unless(app()->isLocal(), 404);

    return view('muestra');
})->name('muestra');
