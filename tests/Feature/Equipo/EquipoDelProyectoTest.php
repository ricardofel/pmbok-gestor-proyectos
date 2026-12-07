<?php

use App\Enums\EstadoProyecto;
use App\Enums\RolProyecto;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

it('el gerente añade a un Aprobador, le cambia el papel y lo quita, y todo queda en la bitácora (FR-015, FR-017)', function () {
    $proyecto = Proyecto::factory()->create();
    $sponsor = Usuario::factory()->create(['nombre' => 'Sponsor']);
    actingAs($proyecto->gerente);

    post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => $sponsor->id, 'rol' => 'aprobador'])
        ->assertSessionHas('aviso', 'Sponsor forma parte del equipo.');
    $membresia = Membresia::query()->where('usuario_id', $sponsor->id)->firstOrFail();
    expect($proyecto->rolDe($sponsor))->toBe(RolProyecto::Aprobador);

    put(route('proyectos.miembros.update', [$proyecto, $membresia]), ['rol' => 'miembro'])->assertSessionHas('aviso', 'Papel actualizado.');
    expect($proyecto->rolDe($sponsor))->toBe(RolProyecto::Miembro);

    delete(route('proyectos.miembros.destroy', [$proyecto, $membresia]))->assertSessionHas('aviso');
    expect($proyecto->rolDe($sponsor))->toBeNull();

    $acciones = RegistroAuditoria::query()->where('entidad', 'membresia')->get()->map(fn (RegistroAuditoria $registro) => $registro->accion->value)->all();
    expect($acciones)->toEqualCanonicalizing(['alta', 'cambio_rol', 'baja']);
});

it('la persona añadida ve el proyecto y la quitada deja de verlo', function () {
    $proyecto = Proyecto::factory()->create();
    $dev = Usuario::factory()->create();
    $membresia = Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id, 'usuario_id' => $dev->id]);

    actingAs($dev);
    get(route('proyectos.show', $proyecto))->assertOk()->assertDontSeeText('Añadir al equipo');

    $membresia->delete();
    get(route('proyectos.show', $proyecto))->assertForbidden();
});

it('no añade a un Superadmin, al gerente, a un desactivado ni a quien ya está (FR-016)', function (string $caso, string $mensaje) {
    $proyecto = Proyecto::factory()->create();
    $persona = match ($caso) {
        'superadmin' => Usuario::factory()->superadmin()->create(),
        'gerente' => $proyecto->gerente,
        'desactivado' => Usuario::factory()->inactivo()->create(),
        'ya está' => Membresia::factory()->create(['proyecto_id' => $proyecto->id])->usuario,
        default => throw new LogicException("Caso desconocido: {$caso}"),
    };
    actingAs($proyecto->gerente);

    post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => $persona->id, 'rol' => 'miembro'])
        ->assertSessionHasErrors(['usuario_id' => $mensaje]);
})->with([
    'Superadmin' => ['superadmin', 'Solo se puede añadir a una persona activa que no sea Superadmin ni el gerente del proyecto.'],
    'el propio gerente' => ['gerente', 'Solo se puede añadir a una persona activa que no sea Superadmin ni el gerente del proyecto.'],
    'desactivado' => ['desactivado', 'Solo se puede añadir a una persona activa que no sea Superadmin ni el gerente del proyecto.'],
    'ya está en el equipo' => ['ya está', 'Esa persona ya está en el equipo.'],
]);

it('valida la persona y el papel', function () {
    $proyecto = Proyecto::factory()->create();
    actingAs($proyecto->gerente);

    post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => 'no-existe', 'rol' => 'jefe'])
        ->assertSessionHasErrors(['usuario_id' => 'Elige a una persona de la lista.', 'rol']);
});

it('solo ofrece como candidatos a quienes pueden entrar', function () {
    $proyecto = Proyecto::factory()->create();
    Usuario::factory()->create(['nombre' => 'Candidata Válida']);
    Usuario::factory()->superadmin()->create(['nombre' => 'Jefa Superadmin']);
    Usuario::factory()->inactivo()->create(['nombre' => 'Persona De Baja']);
    actingAs($proyecto->gerente);

    get(route('proyectos.show', $proyecto))
        ->assertSeeText('Candidata Válida')
        ->assertDontSeeText('Jefa Superadmin')
        ->assertDontSeeText('Persona De Baja');
});

it('niega con 403 cambiar el equipo a quien no es el gerente asignado (historia 3, escenario 4)', function () {
    $proyecto = Proyecto::factory()->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;
    $otro = Usuario::factory()->create();

    foreach ([$aprobador, Usuario::factory()->superadmin()->create(), Proyecto::factory()->create()->gerente] as $usuario) {
        actingAs($usuario);
        post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => $otro->id, 'rol' => 'miembro'])->assertForbidden();
    }
});

it('responde 404 a una membresía de otro proyecto en la URL', function () {
    $proyecto = Proyecto::factory()->create();
    $ajena = Membresia::factory()->create();
    actingAs($proyecto->gerente);

    put(route('proyectos.miembros.update', [$proyecto, $ajena]), ['rol' => 'aprobador'])->assertNotFound();
    delete(route('proyectos.miembros.destroy', [$proyecto, $ajena]))->assertNotFound();
    expect($ajena->fresh())->not->toBeNull();
});

it('no deja sin Aprobador una propuesta de avance pendiente', function () {
    $proyecto = Proyecto::factory()->create(['estado' => EstadoProyecto::PendienteAprobacion]);
    $unico = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id]);
    $mensaje = 'El avance espera la decisión de un Aprobador: añade otro Aprobador antes de quitar a este.';
    actingAs($proyecto->gerente);

    delete(route('proyectos.miembros.destroy', [$proyecto, $unico]))->assertSessionHasErrors(['usuario_id' => $mensaje]);
    put(route('proyectos.miembros.update', [$proyecto, $unico]), ['rol' => 'miembro'])->assertSessionHasErrors(['usuario_id' => $mensaje]);
    expect($unico->fresh()?->rol)->toBe(RolProyecto::Aprobador);

    Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id]);
    delete(route('proyectos.miembros.destroy', [$proyecto, $unico]))->assertSessionHasNoErrors();
    expect($unico->fresh())->toBeNull();
});
