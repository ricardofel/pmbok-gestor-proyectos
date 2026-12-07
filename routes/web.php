<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Auth\RecuperacionContrasenaController;
use App\Http\Controllers\Auth\RestablecimientoContrasenaController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\UsuarioController;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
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
    Route::post('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'store'])->name('contrasena.enviar')->middleware('throttle:10,1');

    Route::get('/restablecer-contrasena/{token}', [RestablecimientoContrasenaController::class, 'create'])->name('contrasena.restablecer');
    Route::post('/restablecer-contrasena', [RestablecimientoContrasenaController::class, 'store'])->name('contrasena.actualizar')->middleware('throttle:10,1');
});

// Con sesión de un usuario activo.
Route::middleware(['auth', 'activo'])->group(function (): void {
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('sesion.cerrar');
    Route::get('/inicio', InicioController::class)->name('inicio');

    Route::get('/proyectos/{proyecto}', [ProyectoController::class, 'show'])
        ->name('proyectos.show')
        ->middleware('can:view,proyecto');

    // Gestión de usuarios: solo el Superadmin (UsuarioPolicy).
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index')->can('viewAny', Usuario::class);
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create')->can('create', Usuario::class);
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store')->can('create', Usuario::class);
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit')->can('update', 'usuario');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update')->can('update', 'usuario');
    Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar')->can('desactivar', 'usuario');
    Route::post('/usuarios/{usuario}/reactivar', [UsuarioController::class, 'reactivar'])->name('usuarios.reactivar')->can('reactivar', 'usuario');

    // Bitácora: solo consulta y solo el Superadmin (RegistroAuditoriaPolicy).
    Route::get('/bitacora', [AuditoriaController::class, 'index'])->name('auditoria.index')->can('viewAny', RegistroAuditoria::class);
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
