<?php

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withCookie;

it('muestra el formulario de inicio de sesión en español', function () {
    get(route('sesion.crear'))
        ->assertOk()
        ->assertSee('<html lang="es"', false)
        ->assertSeeText('Iniciar sesión')
        ->assertSee('name="correo"', false)
        ->assertSee('name="password"', false)
        ->assertSee(route('contrasena.solicitar'));
});

it('entra con correo y contraseña correctos, renueva la sesión y lo registra en la bitácora', function () {
    $usuario = Usuario::factory()->create();
    $identificadorAnterior = Str::random(40);

    withCookie((string) config('session.cookie'), $identificadorAnterior)
        ->post(route('sesion.guardar'), ['correo' => $usuario->correo, 'password' => UsuarioFactory::CONTRASENA])
        ->assertRedirect(route('inicio'));

    assertAuthenticatedAs($usuario);
    expect(app('session.store')->getId())->not->toBe($identificadorAnterior);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe(AccionAuditoria::InicioSesion)
        ->and($registro->usuario_id)->toBe($usuario->id)
        ->and($registro->entidad)->toBe('usuario')
        ->and($registro->entidad_id)->toBe($usuario->id);
});

it('da el mismo error genérico con un correo inexistente, una contraseña incorrecta o un usuario desactivado', function (Closure $credenciales) {
    post(route('sesion.guardar'), $credenciales())
        ->assertSessionHasErrors(['correo' => 'El correo o la contraseña no son correctos.']);

    assertGuest();
    expect(RegistroAuditoria::count())->toBe(0);
})->with([
    'correo inexistente' => fn () => ['correo' => 'nadie@example.com', 'password' => UsuarioFactory::CONTRASENA],
    'contraseña incorrecta' => fn () => ['correo' => Usuario::factory()->create()->correo, 'password' => 'otra-contrasena'],
    'usuario desactivado' => fn () => ['correo' => Usuario::factory()->inactivo()->create()->correo, 'password' => UsuarioFactory::CONTRASENA],
]);

it('trata el correo sin distinguir mayúsculas ni espacios alrededor', function () {
    $usuario = Usuario::factory()->create(['correo' => 'ana@example.com']);

    post(route('sesion.guardar'), ['correo' => '  ANA@Example.com ', 'password' => UsuarioFactory::CONTRASENA])
        ->assertRedirect(route('inicio'));

    assertAuthenticatedAs($usuario);
});

it('pide esperar tras 5 intentos fallidos seguidos con el mismo correo', function () {
    $usuario = Usuario::factory()->create();

    foreach (range(1, 5) as $intento) {
        post(route('sesion.guardar'), ['correo' => $usuario->correo, 'password' => 'otra-contrasena']);
    }

    post(route('sesion.guardar'), ['correo' => $usuario->correo, 'password' => UsuarioFactory::CONTRASENA])
        ->assertSessionHasErrors('correo');

    assertGuest();
    expect(session('errors')->first('correo'))->toContain('Demasiados intentos');
});

it('exige el correo y la contraseña', function () {
    post(route('sesion.guardar'), [])
        ->assertSessionHasErrors(['correo' => 'Falta el correo.', 'password' => 'Falta la contraseña.']);
});

it('lleva al inicio de sesión a quien abre una página interna sin sesión', function () {
    get(route('inicio'))->assertRedirect(route('sesion.crear'));
});

it('lleva al inicio a quien ya tiene sesión y abre el inicio de sesión', function () {
    actingAs(Usuario::factory()->create());

    get(route('sesion.crear'))->assertRedirect(route('inicio'));
});

it('pide esperar si desde la misma IP se falla con muchos correos distintos', function () {
    foreach (range(1, 20) as $numero) {
        post(route('sesion.guardar'), ['correo' => "persona{$numero}@example.com", 'password' => 'mala']);
    }

    post(route('sesion.guardar'), ['correo' => 'otra@example.com', 'password' => 'mala'])
        ->assertSessionHasErrors('correo');

    expect(session('errors')->first('correo'))->toContain('Demasiados intentos');
});
