<?php

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Notifications\EnlaceDeContrasena;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\call;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

it('lista los usuarios con su nombre, correo, rol y estado', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Usuario::factory()->gerente()->create(['nombre' => 'Gerente Uno', 'correo' => 'gerente@example.com']);
    Usuario::factory()->inactivo()->create(['nombre' => 'Persona de Baja']);

    get(route('usuarios.index'))
        ->assertOk()
        ->assertSeeText('Gerente Uno')
        ->assertSeeText('gerente@example.com')
        ->assertSeeText('Gerente de proyecto')
        ->assertSeeText('Persona de Baja')
        ->assertSeeText('De baja')
        ->assertSeeText('Activo');
});

it('da de alta desde el formulario y envía el enlace', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Notification::fake();

    get(route('usuarios.create'))->assertOk()->assertSee('name="rol"', false);

    post(route('usuarios.store'), ['nombre' => 'Gerente Uno', 'correo' => ' Gerente@Example.com', 'rol' => 'administrador'])
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('aviso');

    $usuario = Usuario::where('correo', 'gerente@example.com')->sole();
    expect($usuario->rol)->toBe(Rol::Administrador);
    Notification::assertSentTo($usuario, EnlaceDeContrasena::class);
});

it('da de alta sin rol global a quien solo entrará por membresías', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Notification::fake();

    post(route('usuarios.store'), ['nombre' => 'Miembro Uno', 'correo' => 'miembro@example.com', 'rol' => ''])
        ->assertRedirect(route('usuarios.index'));

    expect(Usuario::where('correo', 'miembro@example.com')->sole()->rol)->toBeNull();
});

it('rechaza un correo que ya tiene cuenta, aunque cambien las mayúsculas', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Usuario::factory()->create(['correo' => 'ana@example.com']);

    post(route('usuarios.store'), ['nombre' => 'Otra Ana', 'correo' => 'ANA@example.com', 'rol' => ''])
        ->assertSessionHasErrors(['correo' => 'El correo ya está en uso.']);

    expect(Usuario::where('correo', 'ana@example.com')->count())->toBe(1);
});

it('valida el alta y muestra cada error junto a su campo', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    post(route('usuarios.store'), ['nombre' => '', 'correo' => 'no-es-un-correo', 'rol' => 'jefe'])
        ->assertSessionHasErrors(['nombre', 'correo', 'rol']);

    expect(Usuario::count())->toBe(1);
});

it('edita el nombre, el correo y el rol de otro usuario', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    $usuario = Usuario::factory()->create(['correo' => 'ana@example.com']);

    get(route('usuarios.edit', $usuario))->assertOk()->assertSee('value="ana@example.com"', false);

    put(route('usuarios.update', $usuario), ['nombre' => 'Ana María', 'correo' => 'ana@example.com', 'rol' => 'administrador'])
        ->assertRedirect(route('usuarios.index'));

    $usuario = $usuario->fresh();
    expect($usuario?->nombre)->toBe('Ana María')
        ->and($usuario?->rol)->toBe(Rol::Administrador);
});

it('no deja poner a un usuario el correo de otro', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Usuario::factory()->create(['correo' => 'ocupado@example.com']);
    $usuario = Usuario::factory()->create();

    put(route('usuarios.update', $usuario), ['nombre' => $usuario->nombre, 'correo' => 'Ocupado@example.com', 'rol' => ''])
        ->assertSessionHasErrors(['correo' => 'El correo ya está en uso.']);
});

it('deja al Superadmin editar su nombre, sin ofrecerle cambiar su rol', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    get(route('usuarios.edit', $superadmin))
        ->assertOk()
        ->assertDontSee('name="rol"', false);

    put(route('usuarios.update', $superadmin), ['nombre' => 'Ana Nueva', 'correo' => $superadmin->correo])
        ->assertRedirect(route('usuarios.index'));

    expect($superadmin->fresh()?->nombre)->toBe('Ana Nueva')
        ->and($superadmin->fresh()?->rol)->toBe(Rol::Superadmin);
});

it('muestra un error si el Superadmin intenta cambiarse el rol', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    put(route('usuarios.update', $superadmin), ['nombre' => 'Ana Admin', 'correo' => $superadmin->correo, 'rol' => ''])
        ->assertSessionHasErrors(['rol' => 'No puedes cambiar tu propio rol.']);

    expect($superadmin->fresh()?->rol)->toBe(Rol::Superadmin);
});

it('da de baja y reactiva a otro usuario', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    $usuario = Usuario::factory()->create();

    post(route('usuarios.desactivar', $usuario))->assertRedirect(route('usuarios.index'));
    expect($usuario->fresh()?->activo)->toBeFalse();

    post(route('usuarios.reactivar', $usuario))->assertRedirect(route('usuarios.index'));
    expect($usuario->fresh()?->activo)->toBeTrue()
        ->and(RegistroAuditoria::pluck('accion')->all())->toContain(AccionAuditoria::Baja, AccionAuditoria::Reactivacion);
});

it('no deja al Superadmin darse de baja', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    post(route('usuarios.desactivar', $superadmin))->assertForbidden();

    expect($superadmin->fresh()?->activo)->toBeTrue();
});

it('niega la gestión de usuarios con 403 a quien no es Superadmin', function (string $metodo, Closure $ruta) {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    $otro = Usuario::factory()->create();
    actingAs(Usuario::factory()->gerente()->create());

    call($metodo, $ruta($otro), ['nombre' => 'X', 'correo' => 'x@example.com', 'rol' => ''])->assertForbidden();
})->with([
    'lista' => ['GET', fn () => route('usuarios.index')],
    'formulario de alta' => ['GET', fn () => route('usuarios.create')],
    'alta' => ['POST', fn () => route('usuarios.store')],
    'formulario de edición' => ['GET', fn (Usuario $u) => route('usuarios.edit', $u)],
    'edición' => ['PUT', fn (Usuario $u) => route('usuarios.update', $u)],
    'baja' => ['POST', fn (Usuario $u) => route('usuarios.desactivar', $u)],
    'reactivación' => ['POST', fn (Usuario $u) => route('usuarios.reactivar', $u)],
]);

it('responde 404 a un usuario que no existe', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    get('/usuarios/6750a1b2c3d4e5f6a7b8c9d0/editar')->assertNotFound();
});

it('muestra los enlaces de usuarios y bitácora en la navegación del Superadmin', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    get(route('inicio'))
        ->assertSee(route('usuarios.index'), false)
        ->assertSee(route('auditoria.index'), false);
});
