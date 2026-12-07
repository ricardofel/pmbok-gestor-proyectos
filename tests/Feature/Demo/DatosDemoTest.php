<?php

use App\Enums\AccionAuditoria;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Enums\RolProyecto;
use App\Enums\Semaforo;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Indicadores;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Artisan::call('demo:reiniciar', ['--force' => true]);
});

function proyectoDemo(Fase $fase): Proyecto
{
    return Proyecto::query()->where('fase_actual', $fase->value)->firstOrFail();
}

it('siembra 19 usuarios: 1 Superadmin, 3 gerentes, y un Aprobador y dos Miembros propios en cada proyecto (FR-001)', function () {
    expect(Usuario::query()->count())->toBe(19)
        ->and(Usuario::query()->where('rol', Rol::Superadmin->value)->pluck('correo')->all())->toBe(['superadmin@example.com'])
        ->and(Usuario::query()->where('rol', Rol::Administrador->value)->orderBy('correo')->pluck('correo')->all())
        ->toBe(['gerente1@example.com', 'gerente2@example.com', 'gerente3@example.com'])
        ->and(Membresia::query()->where('rol', RolProyecto::Aprobador->value)->count())->toBe(5)
        ->and(Membresia::query()->where('rol', RolProyecto::Miembro->value)->count())->toBe(10)
        ->and(Membresia::query()->pluck('usuario_id')->unique()->count())->toBe(15);

    foreach (Proyecto::all() as $proyecto) {
        $papeles = $proyecto->membresias()->get()->map(fn (Membresia $membresia): string => $membresia->rol->value)->sort()->values()->all();
        expect($papeles)->toBe(['aprobador', 'miembro', 'miembro']);
    }

    $aprobador1 = Usuario::query()->where('correo', 'aprobador1@example.com')->firstOrFail();
    expect(Hash::check(DemoSeeder::CONTRASENA, $aprobador1->password))->toBeTrue()
        ->and(proyectoDemo(Fase::Inicio)->rolDe($aprobador1))->toBe(RolProyecto::Aprobador);
});

it('siembra 5 proyectos, uno por fase, repartidos entre los 3 gerentes y con verde, amarillo y rojo (FR-002)', function () {
    $salud = [];
    foreach (Fase::cases() as $fase) {
        $salud[$fase->value] = app(Indicadores::class)->deProyecto(proyectoDemo($fase))['salud'];
    }

    $porGerente = Proyecto::query()->get()->countBy(fn (Proyecto $proyecto): string => (string) $proyecto->gerente?->correo)->sortKeys()->all();

    expect(Proyecto::query()->count())->toBe(5)
        ->and($salud)->toBe([
            'inicio' => Semaforo::Verde,
            'planificacion' => Semaforo::Verde,
            'ejecucion' => Semaforo::Amarillo,
            'seguimiento_y_control' => Semaforo::Rojo,
            'cierre' => Semaforo::Verde,
        ])
        ->and($porGerente)->toBe(['gerente1@example.com' => 2, 'gerente2@example.com' => 2, 'gerente3@example.com' => 1]);
});

it('cada proyecto posterior a Inicio tiene sus fases aprobadas por su Aprobador y en la bitácora (FR-004)', function () {
    foreach (Fase::cases() as $fase) {
        $proyecto = proyectoDemo($fase);
        $aprobador = $proyecto->membresias()->where('rol', RolProyecto::Aprobador->value)->firstOrFail();

        foreach (array_slice(Fase::cases(), 0, $fase->posicion()) as $anterior) {
            $datos = $proyecto->datosDeFase($anterior);
            expect($datos['completada'])->toBeTrue()
                ->and(array_column($datos['entregables'], 'completado'))->each->toBeTrue()
                ->and($datos['aprobaciones'])->toHaveCount(1)
                ->and($datos['aprobaciones'][0])->toMatchArray(['usuario_id' => $aprobador->usuario_id, 'aprobada' => true]);
        }
    }

    expect(RegistroAuditoria::query()->where('accion', AccionAuditoria::PropuestaAvance->value)->count())->toBe(10)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AprobacionAvance->value)->count())->toBe(10);
});

it('el proyecto de Cierre tiene todos sus entregables listos, sin cerrar (paso 7 del guion)', function () {
    $cierre = proyectoDemo(Fase::Cierre);

    expect($cierre->entregablesPendientes())->toBe([])
        ->and($cierre->faseEnCurso()['entregables'])->not->toBe([])
        ->and($cierre->estaArchivado())->toBeFalse();
});

it('el gerente 2 no puede abrir el proyecto en Inicio del gerente 1 (historia 1, escenario 6)', function () {
    actingAs(Usuario::query()->where('correo', 'gerente2@example.com')->firstOrFail());

    get(route('proyectos.show', proyectoDemo(Fase::Inicio)))->assertForbidden();
    get(route('proyectos.show', proyectoDemo(Fase::Ejecucion)))->assertOk();
});
