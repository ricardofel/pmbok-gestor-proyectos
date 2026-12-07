<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;

/*
 * Spec 017, historia 3: la pantalla de inicio de sesión (FR-010). La autenticación real
 * (POST /login) es de la spec 002.
 */

it('muestra el formulario de inicio de sesión con el layout y el tema', function () {
    get('/login')
        ->assertOk()
        ->assertSee('<html lang="es"', false)
        ->assertSee('resources/css/app.css', false)
        ->assertSee('<main id="contenido"', false)
        ->assertSeeText('Iniciar sesión')
        ->assertSee('<form method="POST" action="'.url('/login').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('type="email"', false)
        ->assertSee('autocomplete="username"', false)
        ->assertSee('type="password"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('name="remember"', false)
        ->assertSeeText('Entrar');
});

it('tiene el nombre login, que Laravel usa para redirigir a quien no tiene sesión', function () {
    expect(route('login'))->toBe(url('/login'));
});

it('muestra el error junto al campo y conserva el correo escrito', function () {
    // Simula la respuesta de la 002 ante credenciales incorrectas: vuelve atrás con el error y el correo.
    Route::middleware('web')->post('/prueba-inicio-sesion', fn () => back()
        ->withErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.'])
        ->withInput(request()->only('email')));

    from('/login')->followingRedirects()
        ->post('/prueba-inicio-sesion', ['email' => 'ana@example.com', 'password' => 'secreta'])
        ->assertOk()
        ->assertSee('aria-invalid="true"', false)
        ->assertSeeText('Estas credenciales no coinciden con nuestros registros.')
        ->assertSee('value="ana@example.com"', false)
        ->assertDontSee('secreta');
});

it('lleva a quien ya tiene sesión fuera de la pantalla de inicio de sesión', function () {
    actingAs((new User)->forceFill(['name' => 'Ana']));

    get('/login')->assertRedirect();
});
