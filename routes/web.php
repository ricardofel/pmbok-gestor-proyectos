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
