<?php

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Notifications\EnlaceDeContrasena;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

it('muestra el formulario para pedir el enlace', function () {
    get(route('contrasena.solicitar'))
        ->assertOk()
        ->assertSeeText('Recuperar la contraseña')
        ->assertSee('name="correo"', false);
});

it('envía el enlace a un usuario activo, aunque escriba el correo con mayúsculas', function () {
    Notification::fake();
    $usuario = Usuario::factory()->create(['correo' => 'ana@example.com']);

    post(route('contrasena.enviar'), ['correo' => ' ANA@example.com'])
        ->assertRedirect()
        ->assertSessionHas('aviso', __('passwords.sent'));

    Notification::assertSentTo($usuario, EnlaceDeContrasena::class, function (EnlaceDeContrasena $notificacion) use ($usuario): bool {
        $correo = $notificacion->toMail($usuario);

        return str_contains((string) $correo->actionUrl, '/restablecer-contrasena/'.$notificacion->token)
            && str_contains((string) $correo->actionUrl, 'correo=ana%40example.com');
    });
});

it('responde lo mismo y no envía nada si el correo no tiene cuenta o está desactivado', function (Closure $correo) {
    Notification::fake();

    post(route('contrasena.enviar'), ['correo' => $correo()])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('aviso', __('passwords.sent'));

    Notification::assertNothingSent();
})->with([
    'sin cuenta' => fn () => 'nadie@example.com',
    'desactivado' => fn () => Usuario::factory()->inactivo()->create()->correo,
]);

it('pide esperar un minuto antes de enviar otro enlace al mismo correo, tenga cuenta o no', function (Closure $correo) {
    Notification::fake();
    $direccion = $correo();

    post(route('contrasena.enviar'), ['correo' => $direccion])->assertSessionHasNoErrors();
    post(route('contrasena.enviar'), ['correo' => $direccion])
        ->assertSessionHasErrors(['correo' => __('passwords.throttled')]);

    travel(61)->seconds();
    post(route('contrasena.enviar'), ['correo' => $direccion])->assertSessionHasNoErrors();
})->with([
    'con cuenta' => fn () => Usuario::factory()->create()->correo,
    'sin cuenta' => fn () => 'nadie@example.com',
]);

it('muestra el formulario de la contraseña nueva con el enlace', function () {
    get(route('contrasena.restablecer', ['token' => 'token-de-prueba', 'correo' => 'ana@example.com']))
        ->assertOk()
        ->assertSee('value="ana@example.com"', false)
        ->assertSee('value="token-de-prueba"', false)
        ->assertSee('name="password_confirmation"', false);
});

it('cambia la contraseña con un enlace válido, lo registra en la bitácora y el enlace deja de valer', function () {
    $usuario = Usuario::factory()->create();
    $token = Password::broker()->createToken($usuario);
    $datos = [
        'token' => $token,
        'correo' => $usuario->correo,
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ];

    post(route('contrasena.actualizar'), $datos)
        ->assertRedirect(route('sesion.crear'))
        ->assertSessionHas('aviso', __('passwords.reset'));

    expect(Hash::check('contrasena-nueva', $usuario->fresh()?->password))->toBeTrue();
    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe(AccionAuditoria::RestablecimientoContrasena)
        ->and($registro->usuario_id)->toBe($usuario->id)
        ->and($registro->valor_nuevo)->toBeNull();

    post(route('contrasena.actualizar'), [...$datos, 'password' => 'otra-mas', 'password_confirmation' => 'otra-mas'])
        ->assertSessionHasErrors(['correo' => __('passwords.token')]);
});

it('permite entrar con la contraseña nueva', function () {
    $usuario = Usuario::factory()->create();
    $token = Password::broker()->createToken($usuario);

    post(route('contrasena.actualizar'), [
        'token' => $token,
        'correo' => $usuario->correo,
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ]);

    post(route('sesion.guardar'), ['correo' => $usuario->correo, 'password' => 'contrasena-nueva'])
        ->assertRedirect(route('inicio'));
});

it('rechaza un enlace con más de 60 minutos y no cambia la contraseña', function () {
    $usuario = Usuario::factory()->create();
    $resumenAnterior = $usuario->password;
    $token = Password::broker()->createToken($usuario);

    travel(61)->minutes();

    post(route('contrasena.actualizar'), [
        'token' => $token,
        'correo' => $usuario->correo,
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ])->assertSessionHasErrors(['correo' => __('passwords.token')]);

    expect($usuario->fresh()?->password)->toBe($resumenAnterior);
});

it('rechaza una contraseña de menos de 8 caracteres o sin confirmar', function (array $contrasenas) {
    $usuario = Usuario::factory()->create();

    post(route('contrasena.actualizar'), [
        'token' => Password::broker()->createToken($usuario),
        'correo' => $usuario->correo,
        ...$contrasenas,
    ])->assertSessionHasErrors('password');
})->with([
    'corta' => [['password' => 'corta', 'password_confirmation' => 'corta']],
    'sin confirmar' => [['password' => 'contrasena-nueva', 'password_confirmation' => 'otra-distinta']],
]);

it('arma el enlace del correo con APP_URL aunque la petición llegue con otro Host', function () {
    Notification::fake();
    $usuario = Usuario::factory()->create(['correo' => 'ana@example.com']);

    post('http://atacante.example/recuperar-contrasena', ['correo' => 'ana@example.com']);

    Notification::assertSentTo($usuario, EnlaceDeContrasena::class, function (EnlaceDeContrasena $notificacion) use ($usuario): bool {
        $enlace = (string) $notificacion->toMail($usuario)->actionUrl;

        return str_starts_with($enlace, rtrim((string) config('app.url'), '/').'/restablecer-contrasena/')
            && ! str_contains($enlace, 'atacante.example');
    });
});

it('cierra las demás sesiones del usuario cuando cambia su contraseña', function () {
    $usuario = Usuario::factory()->gerente()->create();
    actingAs($usuario);
    get(route('inicio'))->assertOk();

    $usuario->forceFill(['password' => Hash::make('otra-contrasena-1')])->save();

    get(route('inicio'))->assertRedirect(route('sesion.crear'));
});

it('rechaza un enlace anterior, uno de otra persona y el de un usuario desactivado (FR-008)', function (Closure $preparar) {
    /** @var array{0: Usuario, 1: string, 2: string} $caso */
    $caso = $preparar();
    [$usuario, $token, $correo] = $caso;
    $resumenAnterior = $usuario->password;

    post(route('contrasena.actualizar'), [
        'token' => $token,
        'correo' => $correo,
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ])->assertSessionHasErrors('correo');

    expect($usuario->fresh()?->password)->toBe($resumenAnterior);
})->with([
    'pedido otro enlace después' => fn () => [
        $usuario = Usuario::factory()->create(),
        tap(Password::broker()->createToken($usuario), fn () => Password::broker()->createToken($usuario)),
        $usuario->correo,
    ],
    'enlace de otra persona' => fn () => [
        $usuario = Usuario::factory()->create(),
        Password::broker()->createToken(Usuario::factory()->create()),
        $usuario->correo,
    ],
    'usuario desactivado' => fn () => [
        $usuario = Usuario::factory()->inactivo()->create(),
        Password::broker()->createToken($usuario),
        $usuario->correo,
    ],
]);

it('limita las peticiones de enlaces desde una misma IP y avisa en español', function () {
    Notification::fake();
    foreach (range(1, 10) as $numero) {
        post(route('contrasena.enviar'), ['correo' => "persona{$numero}@example.com"]);
    }

    post(route('contrasena.enviar'), ['correo' => 'otra@example.com'])
        ->assertTooManyRequests()
        ->assertSeeText('Demasiadas peticiones seguidas');
});
