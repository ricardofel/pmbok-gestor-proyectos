<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Portafolio;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

it('registra un proyecto en Inicio, en curso, con los entregables de Inicio y en la bitácora (FR-001, FR-002)', function () {
    plantillaDeFase(Fase::Inicio, ['Acta de constitución', 'Registro de interesados']);
    $superadmin = iniciarComoSuperadmin();
    $gerente = Usuario::factory()->gerente()->create();

    $proyecto = app(Portafolio::class)->registrar($superadmin, 'Portal de clientes', $gerente);

    expect($proyecto->fase_actual)->toBe(Fase::Inicio)
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($proyecto->fases)->toHaveCount(5)
        ->and(array_column($proyecto->entregablesPendientes(), 'nombre'))->toBe(['Acta de constitución', 'Registro de interesados'])
        ->and($proyecto->datosDeFase(Fase::Planificacion)['fecha_inicio'])->toBeNull();

    $alta = RegistroAuditoria::query()->where('entidad', 'proyecto')->where('accion', AccionAuditoria::Alta->value)->firstOrFail();
    expect($alta->valor_nuevo)->toMatchArray(['nombre' => 'Portal de clientes', 'gerente_id' => $gerente->id, 'fase_actual' => 'inicio']);
});

it('no acepta como gerente a quien no es Gerente de proyecto activo', function (Closure $crear) {
    $superadmin = iniciarComoSuperadmin();

    expect(fn () => app(Portafolio::class)->registrar($superadmin, 'Proyecto', $crear()))
        ->toThrow(ValidationException::class, 'El gerente debe ser una persona activa con el rol Gerente de proyecto.');
})->with([
    'sin rol global' => fn () => Usuario::factory()->create(),
    'Superadmin' => fn () => Usuario::factory()->superadmin()->create(),
    'gerente desactivado' => fn () => Usuario::factory()->gerente()->inactivo()->create(),
]);

it('cambia nombre y gerente, y registra cada cambio con el valor anterior y el nuevo (FR-003)', function () {
    $superadmin = iniciarComoSuperadmin();
    $proyecto = Proyecto::factory()->create(['nombre' => 'Antes']);
    $anterior = $proyecto->gerente_id;
    $nuevo = Usuario::factory()->gerente()->create();

    app(Portafolio::class)->actualizar($superadmin, $proyecto, 'Después', $nuevo);

    expect($proyecto->fresh()?->gerente_id)->toBe($nuevo->id)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::Edicion->value)->firstOrFail()->valor_nuevo)->toBe(['nombre' => 'Después'])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AsignacionGerente->value)->firstOrFail()->valor_anterior)->toBe(['gerente_id' => $anterior]);
});

it('no hace gerente a quien ya está en el equipo del proyecto (research R7)', function () {
    $superadmin = iniciarComoSuperadmin();
    $proyecto = Proyecto::factory()->create();
    $gerenteMiembro = Usuario::factory()->gerente()->create();
    Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id, 'usuario_id' => $gerenteMiembro->id]);

    expect(fn () => app(Portafolio::class)->actualizar($superadmin, $proyecto, $proyecto->nombre, $gerenteMiembro))
        ->toThrow(ValidationException::class, 'Esa persona ya está en el equipo del proyecto');
});

it('lista a cada persona solo los proyectos a los que tiene acceso (FR-004, SC-005)', function () {
    $proyectoA = Proyecto::factory()->create(['nombre' => 'Proyecto A']);
    $proyectoB = Proyecto::factory()->create(['nombre' => 'Proyecto B']);
    Proyecto::factory()->create(['nombre' => 'Proyecto C']);
    $miembro = Membresia::factory()->miembro()->create(['proyecto_id' => $proyectoB->id])->usuario;
    $nombres = fn (Usuario $persona): array => array_map(fn (Proyecto $proyecto): string => $proyecto->nombre, app(Portafolio::class)->consultar($persona, [])->items());

    expect($nombres($proyectoA->gerente))->toBe(['Proyecto A'])
        ->and($nombres($miembro))->toBe(['Proyecto B'])
        ->and($nombres(Usuario::factory()->create()))->toBe([])
        ->and($nombres(Usuario::factory()->superadmin()->create()))->toBe(['Proyecto A', 'Proyecto B', 'Proyecto C']);
});

it('filtra el portafolio por fase, gerente y estado a la vez (FR-005)', function () {
    $gerente = Usuario::factory()->gerente()->create();
    Proyecto::factory()->enFase(Fase::Planificacion)->for($gerente, 'gerente')->create(['nombre' => 'Coincide']);
    Proyecto::factory()->enFase(Fase::Inicio)->for($gerente, 'gerente')->create(['nombre' => 'Otra fase']);
    Proyecto::factory()->enFase(Fase::Planificacion)->create(['nombre' => 'Otro gerente']);
    Proyecto::factory()->enFase(Fase::Planificacion)->for($gerente, 'gerente')->create(['nombre' => 'Proyecto Sin Decidir', 'estado' => EstadoProyecto::PendienteAprobacion]);
    iniciarComoSuperadmin();

    get(route('proyectos.index', ['fase' => 'planificacion', 'gerente' => $gerente->id, 'estado' => 'en_curso']))
        ->assertOk()
        ->assertSeeText('Coincide')
        ->assertDontSeeText('Otra fase')
        ->assertDontSeeText('Otro gerente')
        ->assertDontSeeText('Proyecto Sin Decidir');
});

it('rechaza un filtro con una fase que no existe', function () {
    iniciarComoSuperadmin();

    get(route('proyectos.index', ['fase' => 'nada']))
        ->assertRedirect(route('proyectos.index'))
        ->assertSessionHasErrors('fase');
});

it('registra y edita por pantalla', function () {
    iniciarComoSuperadmin();
    $gerente = Usuario::factory()->gerente()->create(['nombre' => 'Gerente Uno']);

    get(route('proyectos.create'))->assertOk()->assertSeeText('Gerente Uno');
    post(route('proyectos.store'), ['nombre' => '', 'gerente_id' => 'no-existe'])
        ->assertSessionHasErrors(['nombre', 'gerente_id' => 'Elige un gerente de la lista.']);
    post(route('proyectos.store'), ['nombre' => 'Portal', 'gerente_id' => $gerente->id])
        ->assertSessionHas('aviso', 'Proyecto registrado. Empieza en la fase Inicio.');

    $proyecto = Proyecto::query()->where('nombre', 'Portal')->firstOrFail();
    get(route('proyectos.edit', $proyecto))->assertOk();
    put(route('proyectos.update', $proyecto), ['nombre' => 'Portal 2', 'gerente_id' => $gerente->id])
        ->assertRedirect(route('proyectos.show', $proyecto));
    expect($proyecto->fresh()?->nombre)->toBe('Portal 2');
});

it('niega con 403 registrar o editar a quien no es Superadmin, y editar un archivado', function () {
    $proyecto = Proyecto::factory()->create();
    actingAs($proyecto->gerente);

    get(route('proyectos.create'))->assertForbidden();
    post(route('proyectos.store'), ['nombre' => 'X', 'gerente_id' => $proyecto->gerente_id])->assertForbidden();
    get(route('proyectos.edit', $proyecto))->assertForbidden();

    $archivado = Proyecto::factory()->archivado()->create();
    actingAs(Usuario::factory()->superadmin()->create());
    get(route('proyectos.edit', $archivado))->assertForbidden();
});

it('enlaza el portafolio desde el inicio y el menú', function () {
    actingAs(Usuario::factory()->gerente()->create());

    get(route('inicio'))->assertOk()->assertSee(route('proyectos.index'), false);
});
