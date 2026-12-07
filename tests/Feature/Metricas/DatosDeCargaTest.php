<?php

use App\Enums\Rol;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\GestionDeUsuarios;
use Database\Seeders\DatosDeCargaSeeder;

use function Pest\Laravel\post;

/*
 * Datos de la prueba de carga (spec 011, data-model «Datos de la carga»; research R7).
 */

function sembrarDatosDeCarga(): void
{
    (new DatosDeCargaSeeder)->setContainer(app())->__invoke();
}

it('crea el usuario de la carga, un gerente y cinco proyectos', function () {
    sembrarDatosDeCarga();

    $usuario = Usuario::query()->where('correo', 'carga@pmbok.test')->firstOrFail();
    $gerente = Usuario::query()->where('correo', 'gerente.carga@pmbok.test')->firstOrFail();
    $proyectos = Proyecto::query()->where('nombre', 'like', 'Proyecto de carga %')->get();

    expect($usuario->rol)->toBe(Rol::Superadmin)
        ->and($usuario->activo)->toBeTrue()
        ->and($gerente->rol)->toBe(Rol::Administrador)
        ->and($proyectos)->toHaveCount(5)
        ->and($proyectos->every(fn (Proyecto $proyecto): bool => $proyecto->gerente_id === $gerente->id))->toBeTrue();
});

it('deja entrar a la carga con su correo y su contraseña', function () {
    sembrarDatosDeCarga();

    post(route('sesion.guardar'), ['correo' => 'carga@pmbok.test', 'password' => 'carga-local-2026'])
        ->assertRedirect(route('inicio'));
});

it('usa el correo y la contraseña de la configuración', function () {
    config(['metricas.carga.correo' => 'otra.carga@pmbok.test', 'metricas.carga.clave' => 'otra-clave-de-carga']);

    sembrarDatosDeCarga();

    post(route('sesion.guardar'), ['correo' => 'otra.carga@pmbok.test', 'password' => 'otra-clave-de-carga'])
        ->assertRedirect(route('inicio'));
});

it('no duplica nada si se ejecuta dos veces', function () {
    sembrarDatosDeCarga();
    sembrarDatosDeCarga();

    expect(Usuario::query()->count())->toBe(2)
        ->and(Proyecto::query()->count())->toBe(5);
});

it('completa lo que falte si una ejecución anterior quedó a medias', function () {
    app(GestionDeUsuarios::class)->crearSuperadmin('Usuario de la carga', 'carga@pmbok.test', 'carga-local-2026');

    sembrarDatosDeCarga();

    expect(Usuario::query()->where('correo', 'gerente.carga@pmbok.test')->exists())->toBeTrue()
        ->and(Proyecto::query()->where('nombre', 'like', 'Proyecto de carga %')->count())->toBe(5);
});

it('se niega fuera de los entornos de desarrollo y de CI', function (string $entorno) {
    app()['env'] = $entorno;

    expect(fn () => sembrarDatosDeCarga())->toThrow(RuntimeException::class)
        ->and(Usuario::query()->count())->toBe(0);
})->with(['production', 'staging']);
