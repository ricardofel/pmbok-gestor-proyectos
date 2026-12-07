<?php

use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('niega con 403 y sin datos el proyecto a un gerente de otro proyecto', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto Reservado']);
    actingAs(Proyecto::factory()->create()->gerente);

    get(route('proyectos.show', $proyecto))
        ->assertForbidden()
        ->assertDontSeeText('Proyecto Reservado')
        ->assertSeeText('No tienes permiso para ver esta página');
});

it('muestra el proyecto a quien tiene un papel en él', function (string $papel) {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto Compartido']);

    $usuario = match ($papel) {
        'gerente asignado' => $proyecto->gerente,
        'aprobador' => Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario,
        'miembro' => Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario,
        'superadmin' => Usuario::factory()->superadmin()->create(),
        default => throw new LogicException("Papel desconocido: {$papel}"),
    };
    actingAs($usuario);

    get(route('proyectos.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Proyecto Compartido')
        ->assertSeeText($proyecto->gerente->nombre);
})->with(['gerente asignado', 'aprobador', 'miembro', 'superadmin']);

it('responde 404 a un proyecto que no existe o a un identificador no válido', function (string $identificador) {
    actingAs(Usuario::factory()->superadmin()->create());

    get('/proyectos/'.$identificador)->assertNotFound();
})->with([
    'no existe' => '6750a1b2c3d4e5f6a7b8c9d0',
    'no válido' => 'no-es-un-identificador',
]);

it('pide iniciar sesión para ver un proyecto', function () {
    get(route('proyectos.show', Proyecto::factory()->create()))->assertRedirect(route('sesion.crear'));
});
