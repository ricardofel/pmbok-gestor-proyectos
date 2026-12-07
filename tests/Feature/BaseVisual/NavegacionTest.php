<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/*
 * Spec 017, historia 1: navegación por rol (FR-002).
 */

function registrarRutasDeNavegacion(): void
{
    Route::get('/proyectos', fn () => 'ok')->name('proyectos.index');
    Route::get('/usuarios', fn () => 'ok')->name('usuarios.index');
    Route::get('/auditoria', fn () => 'ok')->name('auditoria.index');
    Route::getRoutes()->refreshNameLookups();
}

function usuarioConRol(?string $rol): User
{
    return (new User)->forceFill(['name' => 'Ana Torres', 'email' => 'ana@example.com', 'rol' => $rol]);
}

it('muestra al Superadmin las opciones comunes y las de administración', function () {
    registrarRutasDeNavegacion();
    $this->actingAs(usuarioConRol('SUPERADMIN'));

    $html = (string) $this->blade('<x-layout titulo="X">Y</x-layout>');

    expect($html)
        ->toContain('aria-label="Principal"')
        ->toContain('Portafolio')
        ->toContain('Usuarios')
        ->toContain('Bitácora')
        ->toContain('Ana Torres')
        ->toContain('Cerrar sesión');
});

it('oculta las opciones de administración a quien no es Superadmin', function (?string $rol) {
    registrarRutasDeNavegacion();
    $this->actingAs(usuarioConRol($rol));

    $html = (string) $this->blade('<x-layout titulo="X">Y</x-layout>');

    expect($html)->toContain('Portafolio')->not->toContain('Usuarios')->not->toContain('Bitácora');
})->with([
    'gerente (ADMINISTRADOR)' => 'ADMINISTRADOR',
    'sin rol global' => null,
]);

it('acepta el rol como enum respaldado', function () {
    registrarRutasDeNavegacion();
    $usuario = usuarioConRol(null);
    $usuario->setRawAttributes(['name' => 'Ana', 'rol' => RolDePrueba::Superadmin]);
    $this->actingAs($usuario);

    expect((string) $this->blade('<x-layout titulo="X">Y</x-layout>'))->toContain('Bitácora');
});

it('no muestra opciones cuya pantalla todavía no existe', function () {
    $this->actingAs(usuarioConRol('SUPERADMIN'));

    $html = (string) $this->blade('<x-layout titulo="X">Y</x-layout>');

    expect($html)->not->toContain('Portafolio')->not->toContain('Bitácora');
});

it('marca como actual la opción de la sección en la que se está', function () {
    Route::get('/proyectos/{id}', fn () => Blade::render('<x-layout titulo="Proyecto">Y</x-layout>'))->name('proyectos.show');
    registrarRutasDeNavegacion();
    $this->actingAs(usuarioConRol('SUPERADMIN'));

    $html = $this->get('/proyectos/1')->getContent();

    expect($html)->toMatch('/<a[^>]*href="[^"]*\/proyectos"[^>]*aria-current="page"/')
        ->and(substr_count((string) $html, 'aria-current="page"'))->toBe(1);
});

enum RolDePrueba: string
{
    case Superadmin = 'SUPERADMIN';
}
