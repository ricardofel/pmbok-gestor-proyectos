<?php

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\GestionDeUsuarios;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Un registro con fecha fija, guardado directamente para preparar la consulta.
 *
 * @param  array<string, mixed>  $datos
 */
function registroDePrueba(string $entidadId, string $fecha, array $datos = []): RegistroAuditoria
{
    return RegistroAuditoria::create([
        'usuario_id' => null,
        'accion' => AccionAuditoria::Edicion,
        'entidad' => 'usuario',
        'entidad_id' => $entidadId,
        'fecha' => CarbonImmutable::parse($fecha, 'America/Guayaquil'),
        'valor_anterior' => null,
        'valor_nuevo' => null,
        ...$datos,
    ]);
}

it('muestra los registros de la más reciente a la más antigua, con su autor o «Sistema»', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    registroDePrueba('registro-antiguo', '2026-11-01 09:00');
    registroDePrueba('registro-reciente', '2026-12-05 10:00', ['usuario_id' => $superadmin->id]);
    registroDePrueba('registro-medio', '2026-11-20 12:30', ['valor_anterior' => ['rol' => 'administrador'], 'valor_nuevo' => ['rol' => null]]);

    get(route('auditoria.index'))
        ->assertOk()
        ->assertSeeInOrder(['registro-reciente', 'registro-medio', 'registro-antiguo'])
        ->assertSeeText('05/12/2026 10:00')
        ->assertSeeText('Ana Admin')
        ->assertSeeText('Sistema')
        ->assertSeeText('Gerente de proyecto')
        ->assertSeeText('Sin rol global')
        ->assertSeeText('Edición');
});

it('filtra por autor, acción, tipo de registro y fechas a la vez', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    $otro = Usuario::factory()->create();
    registroDePrueba('coincide', '2026-12-02 10:00', ['usuario_id' => $superadmin->id, 'accion' => AccionAuditoria::Baja]);
    registroDePrueba('otro-autor', '2026-12-02 10:00', ['usuario_id' => $otro->id, 'accion' => AccionAuditoria::Baja]);
    registroDePrueba('otra-accion', '2026-12-02 10:00', ['usuario_id' => $superadmin->id, 'accion' => AccionAuditoria::Alta]);
    registroDePrueba('otra-entidad', '2026-12-02 10:00', ['usuario_id' => $superadmin->id, 'accion' => AccionAuditoria::Baja, 'entidad' => 'proyecto']);
    registroDePrueba('fuera-de-fechas', '2026-12-04 10:00', ['usuario_id' => $superadmin->id, 'accion' => AccionAuditoria::Baja]);

    get(route('auditoria.index', [
        'autor' => $superadmin->id,
        'accion' => 'baja',
        'entidad' => 'usuario',
        'desde' => '2026-12-01',
        'hasta' => '2026-12-03',
    ]))
        ->assertOk()
        ->assertSee('<option value="proyecto"', false)
        ->assertSee('<option value="usuario" selected', false)
        ->assertSeeText('coincide')
        ->assertDontSeeText('otro-autor')
        ->assertDontSeeText('otra-accion')
        ->assertDontSeeText('otra-entidad')
        ->assertDontSeeText('fuera-de-fechas');
});

it('filtra lo que hizo el sistema', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    registroDePrueba('del-sistema', '2026-12-02 10:00');
    registroDePrueba('de-una-persona', '2026-12-02 10:00', ['usuario_id' => $superadmin->id]);

    get(route('auditoria.index', ['autor' => 'sistema']))
        ->assertSeeText('del-sistema')
        ->assertDontSeeText('de-una-persona');
});

it('entiende las fechas del filtro en la hora de Ecuador e incluye el día final completo', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    registroDePrueba('noche-del-30', '2026-11-30 22:00');
    registroDePrueba('primera-hora-del-1', '2026-12-01 00:05');
    registroDePrueba('ultima-hora-del-3', '2026-12-03 23:55');
    registroDePrueba('primera-hora-del-4', '2026-12-04 00:05');

    get(route('auditoria.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-03']))
        ->assertSeeText('primera-hora-del-1')
        ->assertSeeText('ultima-hora-del-3')
        ->assertDontSeeText('noche-del-30')
        ->assertDontSeeText('primera-hora-del-4');
});

it('da un error si la fecha final es anterior a la inicial', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    get(route('auditoria.index', ['desde' => '2026-12-10', 'hasta' => '2026-12-01']))
        ->assertRedirect(route('auditoria.index'))
        ->assertSessionHasErrors('hasta');
});

it('pagina de 25 en 25', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    foreach (range(1, 30) as $numero) {
        registroDePrueba(sprintf('registro-%02d', $numero), '2026-12-01 10:00:'.sprintf('%02d', $numero));
    }

    get(route('auditoria.index'))
        ->assertSeeText('registro-30')
        ->assertSeeText('registro-06')
        ->assertDontSeeText('registro-05')
        ->assertSeeText('Página 1 de 2');

    get(route('auditoria.index', ['page' => 2]))
        ->assertSeeText('registro-05')
        ->assertSeeText('registro-01')
        ->assertDontSeeText('registro-06');
});

it('niega la bitácora con 403 a quien no es Superadmin', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    actingAs(Usuario::factory()->gerente()->create());

    get(route('auditoria.index'))->assertForbidden();
});

it('no tiene ninguna ruta para cambiar o borrar registros de la bitácora', function () {
    iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    $metodos = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'bitacora'))
        ->flatMap(fn ($ruta) => $ruta->methods())
        ->unique()
        ->sort()
        ->values()
        ->all();

    expect($metodos)->toBe(['GET', 'HEAD']);
});

it('no guarda contraseñas, resúmenes ni tokens tras alta, restablecimiento, sesión, edición y baja (SC-006)', function () {
    $superadmin = iniciarComoSuperadmin(['nombre' => 'Ana Admin']);
    Notification::fake();
    $gestion = app(GestionDeUsuarios::class);

    $usuario = $gestion->darDeAlta($superadmin, 'Gerente Uno', 'gerente@example.com', Rol::Administrador);
    $token = Password::broker()->createToken($usuario);
    post(route('sesion.cerrar'));
    post(route('contrasena.actualizar'), [
        'token' => $token,
        'correo' => 'gerente@example.com',
        'password' => 'contrasena-secreta',
        'password_confirmation' => 'contrasena-secreta',
    ]);
    post(route('sesion.guardar'), ['correo' => 'gerente@example.com', 'password' => 'contrasena-secreta']);
    post(route('sesion.cerrar'));
    $gestion->actualizar($superadmin, $usuario->fresh(), 'Gerente Uno Bis', 'gerente@example.com', null);
    $gestion->desactivar($superadmin, $usuario->fresh());

    $bitacora = RegistroAuditoria::all()->toJson();
    $resumen = (string) $usuario->fresh()?->password;

    expect(RegistroAuditoria::count())->toBeGreaterThanOrEqual(7)
        ->and($bitacora)->not->toContain('contrasena-secreta')
        ->and($bitacora)->not->toContain($resumen)
        ->and($bitacora)->not->toContain($token)
        ->and($bitacora)->not->toContain('password')
        ->and($bitacora)->not->toContain('remember_token');
});
