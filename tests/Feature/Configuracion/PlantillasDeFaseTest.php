<?php

use App\Enums\AccionAuditoria;
use App\Enums\DominioDesempeno;
use App\Enums\Fase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Fases;
use App\Services\PlantillasDeFase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('el Superadmin añade y quita entregables de una fase, y queda en la bitácora (FR-018)', function () {
    iniciarComoSuperadmin();

    get(route('configuracion.fases'))->assertOk()->assertSeeText('Seguimiento y control');

    post(route('configuracion.fases.entregables.store', 'planificacion'), ['nombre' => 'Plan de comunicaciones', 'dominios' => ['interesados']])
        ->assertRedirect(route('configuracion.fases'));
    expect(app(PlantillasDeFase::class)->entregablesDe(Fase::Planificacion))
        ->toBe([['clave' => 'plan-de-comunicaciones', 'nombre' => 'Plan de comunicaciones', 'dominios' => ['interesados']]]);

    get(route('configuracion.fases'))->assertSeeText('Plan de comunicaciones')->assertSeeText('Interesados');

    delete(route('configuracion.fases.entregables.destroy', ['planificacion', 'plan-de-comunicaciones']))->assertRedirect(route('configuracion.fases'));
    expect(app(PlantillasDeFase::class)->entregablesDe(Fase::Planificacion))->toBe([])
        ->and(RegistroAuditoria::query()->where('entidad', 'plantilla_fase')->where('accion', AccionAuditoria::Edicion->value)->count())->toBe(2);
});

it('valida el nombre, que no se repita en la fase, y al menos un dominio', function () {
    iniciarComoSuperadmin();
    plantillaDeFase(Fase::Inicio, ['Acta de constitución']);

    post(route('configuracion.fases.entregables.store', 'inicio'), ['nombre' => '', 'dominios' => []])
        ->assertSessionHasErrors(['nombre', 'dominios']);
    post(route('configuracion.fases.entregables.store', 'inicio'), ['nombre' => 'acta de constitución', 'dominios' => ['equipo']])
        ->assertSessionHasErrors(['nombre' => 'Ya hay un entregable con ese nombre en esta fase.']);
    post(route('configuracion.fases.entregables.store', 'inicio'), ['nombre' => 'Otro', 'dominios' => ['no-existe']])
        ->assertSessionHasErrors('dominios.0');
});

it('responde 404 a una fase o un entregable que no existen', function () {
    iniciarComoSuperadmin();

    post(route('configuracion.fases.entregables.store', 'nada'), ['nombre' => 'X', 'dominios' => ['equipo']])->assertNotFound();
    delete(route('configuracion.fases.entregables.destroy', ['inicio', 'no-existe']))->assertNotFound();
});

it('los cambios no tocan las fases ya empezadas y sí las que empiezan después (FR-019)', function () {
    plantillaDeFase(Fase::Planificacion, ['Plan del proyecto']);
    $yaEnPlanificacion = Proyecto::factory()->enFase(Fase::Planificacion, ['Plan del proyecto' => false])->create();
    $enInicio = Proyecto::factory()->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $enInicio->id])->usuario;

    app(PlantillasDeFase::class)->agregar(Usuario::factory()->superadmin()->create(), Fase::Planificacion, 'Plan de comunicaciones', [DominioDesempeno::Interesados]);

    $fases = app(Fases::class);
    $fases->proponerAvance($enInicio->gerente, $enInicio, null);
    $fases->aprobarAvance($aprobador, $enInicio, 'Sí');

    expect(array_column($yaEnPlanificacion->fresh()?->entregablesPendientes() ?? [], 'nombre'))->toBe(['Plan del proyecto'])
        ->and(array_column($enInicio->fresh()?->entregablesPendientes() ?? [], 'nombre'))->toBe(['Plan del proyecto', 'Plan de comunicaciones']);
});

it('niega la configuración con 403 a quien no es Superadmin', function () {
    actingAs(Usuario::factory()->gerente()->create());

    get(route('configuracion.fases'))->assertForbidden();
    post(route('configuracion.fases.entregables.store', 'inicio'), ['nombre' => 'X', 'dominios' => ['equipo']])->assertForbidden();
});

it('trae la lista por defecto de la migración (FR-020)', function () {
    Artisan::call('migrate:fresh', ['--force' => true]);

    expect(array_column(app(PlantillasDeFase::class)->entregablesDe(Fase::Inicio), 'nombre'))->toBe(['Acta de constitución', 'Registro de interesados'])
        ->and(app(PlantillasDeFase::class)->entregablesDe(Fase::Cierre))->toHaveCount(3);
});

it('completa los proyectos creados antes de la spec 003: en Inicio, en curso y con sus entregables', function () {
    // La migración es una clase anónima: up() y down() son suyos, no de Migration.
    $migracion = require database_path('migrations/2026_12_07_000002_crear_fases_y_plantillas.php');
    $migracion->down();
    DB::connection('mongodb')->table('proyectos')->insert(['nombre' => 'Proyecto de la 002', 'gerente_id' => 'alguien']);

    $migracion->up();

    $proyecto = Proyecto::query()->where('nombre', 'Proyecto de la 002')->firstOrFail();
    expect($proyecto->fase_actual)->toBe(Fase::Inicio)
        ->and($proyecto->fases)->toHaveCount(5)
        ->and(array_column($proyecto->entregablesPendientes(), 'nombre'))->toBe(['Acta de constitución', 'Registro de interesados']);
});

it('no acepta un nombre de entregable sin letras ni números, que quedaría sin clave', function () {
    iniciarComoSuperadmin();

    post(route('configuracion.fases.entregables.store', 'inicio'), ['nombre' => '¿?!', 'dominios' => ['equipo']])
        ->assertSessionHasErrors(['nombre' => 'El nombre debe tener al menos una letra o un número.']);
    expect(app(PlantillasDeFase::class)->entregablesDe(Fase::Inicio))->toBe([]);
});
