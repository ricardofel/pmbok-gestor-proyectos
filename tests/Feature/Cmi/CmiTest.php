<?php

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Semaforo;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\Indicadores;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-07 15:00:00');
});

/**
 * Un proyecto que lleva los días indicados en su fase y, si se pide, esperando aprobación.
 *
 * @param  array<string, bool>  $entregables
 * @param  array<string, mixed>  $atributos
 */
function proyectoConDias(Fase $fase, int $diasEnFase, array $entregables = [], ?int $diasEsperando = null, array $atributos = []): Proyecto
{
    $proyecto = Proyecto::factory()->enFase($fase, $entregables)->create($atributos);
    $fases = $proyecto->fases;
    $posicion = $fase->posicion();
    $fases[$posicion]['fecha_inicio'] = CarbonImmutable::now('UTC')->subDays($diasEnFase)->toIso8601String();
    $cambios = ['fases' => $fases];

    if ($diasEsperando !== null) {
        $fases[$posicion]['propuesta'] = [
            'fecha' => CarbonImmutable::now('UTC')->subDays($diasEsperando)->toIso8601String(),
            'usuario_id' => $proyecto->gerente_id,
            'comentario' => null,
        ];
        $cambios = ['fases' => $fases, 'estado' => EstadoProyecto::PendienteAprobacion];
    }

    $proyecto->update($cambios);

    return $proyecto->refresh();
}

describe('servicio de indicadores', function () {
    it('pone el semáforo según los umbrales por defecto (FR-005, SC-003)', function (int $dias, Semaforo $esperado) {
        expect(app(Indicadores::class)->semaforo($dias, 30, 60))->toBe($esperado);
    })->with([
        '0 días' => [0, Semaforo::Verde],
        '29 días' => [29, Semaforo::Verde],
        '30 días' => [30, Semaforo::Amarillo],
        '59 días' => [59, Semaforo::Amarillo],
        '60 días' => [60, Semaforo::Rojo],
    ]);

    it('calcula el CMI de un proyecto en curso con los datos registrados (FR-001, FR-002, SC-002)', function () {
        $proyecto = proyectoConDias(Fase::Planificacion, 10, ['Plan del proyecto' => true, 'Registro de riesgos' => false]);

        $cmi = app(Indicadores::class)->deProyecto($proyecto);

        expect($cmi['gerente'])->toBe($proyecto->gerente?->nombre)
            ->and($cmi['dias_en_fase'])->toBe(10)
            ->and($cmi['dias_esperando'])->toBeNull()
            ->and($cmi['completos'])->toBe(['Plan del proyecto'])
            ->and($cmi['pendientes'])->toBe(['Registro de riesgos'])
            ->and($cmi['porcentaje'])->toBe(50)
            ->and($cmi['indicadores'])->toHaveCount(1)
            ->and($cmi['indicadores'][0])->toMatchArray(['clave' => 'dias_en_fase', 'valor' => 10, 'amarillo' => 30, 'rojo' => 60, 'semaforo' => Semaforo::Verde])
            ->and($cmi['salud'])->toBe(Semaforo::Verde)
            ->and($cmi['motivo'])->toBeNull();
    });

    it('la salud es el peor semáforo: esperar 8 días la aprobación la pone en rojo (FR-003, FR-006)', function () {
        $proyecto = proyectoConDias(Fase::Ejecucion, 12, ['Entregable' => true], diasEsperando: 8);

        $cmi = app(Indicadores::class)->deProyecto($proyecto);

        expect($cmi['dias_esperando'])->toBe(8)
            ->and(array_column($cmi['indicadores'], 'semaforo', 'clave'))->toBe(['dias_en_fase' => Semaforo::Verde, 'dias_esperando_aprobacion' => Semaforo::Rojo])
            ->and($cmi['salud'])->toBe(Semaforo::Rojo)
            ->and($cmi['motivo'])->toBe('Espera la decisión del Aprobador desde hace 8 días (rojo desde 7).');
    });

    it('explica el motivo de una alerta por días en la fase', function () {
        $cmi = app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Planificacion, 45));

        expect($cmi['salud'])->toBe(Semaforo::Amarillo)
            ->and($cmi['motivo'])->toBe('Lleva 45 días en Planificación (amarillo desde 30).');
    });

    it('un proyecto archivado no tiene salud ni alerta', function () {
        $proyecto = Proyecto::factory()->enFase(Fase::Cierre, ['Informe final' => true])->archivado()->create();

        $cmi = app(Indicadores::class)->deProyecto($proyecto);

        expect($cmi['salud'])->toBeNull()
            ->and($cmi['indicadores'])->toBe([])
            ->and($cmi['porcentaje'])->toBe(100);
    });

    it('una fase sin entregables obligatorios da 0 de 0 y no cuenta como alerta', function () {
        $cmi = app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Inicio, 2));

        expect($cmi['completos'])->toBe([])
            ->and($cmi['pendientes'])->toBe([])
            ->and($cmi['porcentaje'])->toBe(0)
            ->and($cmi['salud'])->toBe(Semaforo::Verde);
    });

    it('lee los umbrales de la configuración (para la spec 010)', function () {
        config(['indicadores.dias_en_fase' => ['amarillo' => 5, 'rojo' => 9]]);

        $cmi = app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Inicio, 6));

        expect($cmi['indicadores'][0])->toMatchArray(['amarillo' => 5, 'rojo' => 9, 'semaforo' => Semaforo::Amarillo]);
    });

    it('resume el portafolio con cifras que coinciden con los registros (FR-008 a FR-010)', function () {
        $ana = Usuario::factory()->gerente()->create(['nombre' => 'Ana Gerente']);
        $beto = Usuario::factory()->gerente()->create(['nombre' => 'Beto Gerente']);
        proyectoConDias(Fase::Inicio, 5, atributos: ['nombre' => 'P-verde', 'gerente_id' => $ana->id]);
        proyectoConDias(Fase::Planificacion, 40, atributos: ['nombre' => 'P-amarillo', 'gerente_id' => $ana->id]);
        proyectoConDias(Fase::Planificacion, 70, atributos: ['nombre' => 'P-rojo-fase', 'gerente_id' => $beto->id]);
        proyectoConDias(Fase::Ejecucion, 10, diasEsperando: 8, atributos: ['nombre' => 'P-rojo-espera', 'gerente_id' => $beto->id]);
        Proyecto::factory()->enFase(Fase::Cierre)->archivado()->create(['nombre' => 'P-archivado', 'gerente_id' => $ana->id]);

        $cmi = app(Indicadores::class)->dePortafolio();

        expect($cmi['totales'])->toBe(['proyectos' => 5, 'en_curso' => 3, 'pendiente_aprobacion' => 1, 'archivados' => 1])
            ->and(array_map(fn (array $fila): int => $fila['proyectos'], $cmi['por_fase']))->toBe([1, 2, 1, 0, 0])
            ->and(array_map(fn (array $fila): array => [$fila['gerente'], $fila['proyectos'], $fila['en_alerta']], $cmi['por_gerente']))
            ->toBe([['Ana Gerente', 3, 1], ['Beto Gerente', 2, 2]])
            ->and(array_map(fn (array $fila): int => $fila['proyectos'], $cmi['por_salud']))->toBe([1, 1, 2])
            ->and(array_map(fn (array $alerta): string => $alerta['proyecto']->nombre, $cmi['alertas']))
            ->toBe(['P-rojo-fase', 'P-rojo-espera', 'P-amarillo']);
    });

    it('un portafolio vacío no tiene alertas', function () {
        $cmi = app(Indicadores::class)->dePortafolio();

        expect($cmi['totales']['proyectos'])->toBe(0)
            ->and($cmi['alertas'])->toBe([])
            ->and($cmi['por_gerente'])->toBe([]);
    });
});

describe('pantallas', function () {
    it('el gerente ve el CMI de su proyecto: fase, días, entregables y salud (historia 1)', function () {
        $proyecto = proyectoConDias(Fase::Planificacion, 45, ['Plan del proyecto' => true, 'Registro de riesgos' => false, 'Matriz RACI' => false, 'Líneas base aprobadas' => false]);
        actingAs($proyecto->gerente);

        get(route('proyectos.show', $proyecto))->assertSee(route('proyectos.cmi', $proyecto), false);

        get(route('proyectos.cmi', $proyecto))
            ->assertOk()
            ->assertSeeText('Cuadro de mando: '.$proyecto->nombre)
            ->assertSeeText('Planificación')
            ->assertSeeInOrder(['Días en la fase', '45 días', 'Amarillo', 'amarillo desde 30, rojo desde 60'])
            ->assertSeeText('1 de 4 completos (25 %)')
            ->assertSeeInOrder(['Pendientes', 'Registro de riesgos', 'Matriz RACI', 'Líneas base aprobadas', 'Completos', 'Plan del proyecto'])
            ->assertSeeInOrder(['Salud general', 'Amarillo', 'Lleva 45 días en Planificación (amarillo desde 30).']);
    });

    it('el Superadmin ve el CMI de cualquier proyecto en lectura, con la espera de aprobación', function () {
        $proyecto = proyectoConDias(Fase::Ejecucion, 3, ['Entregable' => true], diasEsperando: 1);
        iniciarComoSuperadmin();

        get(route('proyectos.cmi', $proyecto))
            ->assertOk()
            ->assertSeeInOrder(['Días esperando aprobación', '1 día', 'Verde'])
            ->assertSeeText('Esperando aprobación');
    });

    it('muestra un proyecto archivado sin semáforo de salud', function () {
        $proyecto = Proyecto::factory()->enFase(Fase::Cierre, ['Informe final' => true])->archivado()->create();
        actingAs($proyecto->gerente);

        get(route('proyectos.cmi', $proyecto))
            ->assertOk()
            ->assertSeeText('El proyecto está archivado: ya no tiene semáforo de salud.')
            ->assertDontSeeText('Salud general');
    });

    it('niega con 403 el CMI del proyecto a quien no es su gerente ni Superadmin, y no le muestra el enlace (ESC-02)', function (string $papel) {
        $proyecto = Proyecto::factory()->create();
        $usuario = match ($papel) {
            'aprobador' => Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario,
            'miembro' => Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario,
            'otro gerente' => Proyecto::factory()->create()->gerente,
            default => throw new LogicException("Papel desconocido: {$papel}"),
        };
        actingAs($usuario);

        get(route('proyectos.cmi', $proyecto))->assertForbidden();

        if ($papel !== 'otro gerente') {
            get(route('proyectos.show', $proyecto))->assertOk()->assertDontSee(route('proyectos.cmi', $proyecto), false);
        }
    })->with(['aprobador', 'miembro', 'otro gerente']);

    it('el Superadmin ve el CMI del portafolio con distribuciones y alertas enlazadas (historia 2)', function () {
        $ana = Usuario::factory()->gerente()->create(['nombre' => 'Ana Gerente']);
        $verde = proyectoConDias(Fase::Inicio, 5, atributos: ['nombre' => 'P-verde', 'gerente_id' => $ana->id]);
        $amarillo = proyectoConDias(Fase::Planificacion, 40, atributos: ['nombre' => 'P-amarillo', 'gerente_id' => $ana->id]);
        $rojo = proyectoConDias(Fase::Ejecucion, 10, diasEsperando: 8, atributos: ['nombre' => 'P-rojo']);
        iniciarComoSuperadmin();

        get(route('inicio'))->assertSee(route('cmi.portafolio'), false);

        get(route('cmi.portafolio'))
            ->assertOk()
            ->assertSeeText('Cuadro de mando del portafolio')
            ->assertSeeInOrder(['Proyectos por fase', 'Inicio', '1', 'Planificación', '1', 'Ejecución', '1'])
            ->assertSeeInOrder(['Proyectos por gerente', 'Ana Gerente', '2', '1'])
            ->assertSeeInOrder(['Proyectos con alerta', 'P-rojo', 'Rojo', 'Espera la decisión del Aprobador desde hace 8 días (rojo desde 7).', 'P-amarillo', 'Amarillo'])
            ->assertSee(route('proyectos.cmi', $rojo), false)
            ->assertSee(route('proyectos.cmi', $amarillo), false)
            ->assertSeeInOrder(['Ranking de salud de los proyectos activos', 'P-rojo', 'P-amarillo', 'P-verde']);
    });

    it('muestra un estado vacío sin proyectos', function () {
        iniciarComoSuperadmin();

        get(route('cmi.portafolio'))
            ->assertOk()
            ->assertSeeText('Todavía no hay proyectos registrados.');
    });

    it('niega con 403 el CMI del portafolio a quien no es Superadmin, y no le muestra el enlace', function () {
        $proyecto = Proyecto::factory()->create();
        actingAs($proyecto->gerente);

        get(route('cmi.portafolio'))->assertForbidden();
        get(route('inicio'))->assertDontSee(route('cmi.portafolio'), false);
    });
});

describe('casos límite (revisión de código)', function () {
    it('cuenta días completos: 29 días y 23 horas siguen en verde y 30 exactos pasan a amarillo (R4, SC-003)', function () {
        $proyecto = proyectoConDias(Fase::Inicio, 0);
        $fases = $proyecto->fases;
        $fases[0]['fecha_inicio'] = CarbonImmutable::now('UTC')->subDays(30)->addHour()->toIso8601String();
        $proyecto->update(['fases' => $fases]);

        $casi = app(Indicadores::class)->deProyecto($proyecto->refresh());
        $justo = app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Inicio, 30));

        expect([$casi['dias_en_fase'], $casi['salud']])->toBe([29, Semaforo::Verde])
            ->and([$justo['dias_en_fase'], $justo['salud']])->toBe([30, Semaforo::Amarillo]);
    });

    it('con dos indicadores del mismo color, el motivo es el de días en la fase (R3)', function () {
        $cmi = app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Ejecucion, 35, ['Entregable' => true], diasEsperando: 4));

        expect($cmi['salud'])->toBe(Semaforo::Amarillo)
            ->and($cmi['motivo'])->toBe('Lleva 35 días en Ejecución (amarillo desde 30).');
    });

    it('ordena las alertas del mismo color por días en la fase, de más a menos', function () {
        proyectoConDias(Fase::Inicio, 31, atributos: ['nombre' => 'Menos días']);
        proyectoConDias(Fase::Inicio, 50, atributos: ['nombre' => 'Más días']);

        $nombres = array_map(fn (array $alerta): string => $alerta['proyecto']->nombre, app(Indicadores::class)->dePortafolio()['alertas']);

        expect($nombres)->toBe(['Más días', 'Menos días']);
    });

    it('agrupa como «Sin asignar» los proyectos cuyo gerente ya no existe, y ordena los nombres con tildes', function () {
        $alvaro = Usuario::factory()->gerente()->create(['nombre' => 'Álvaro Gerente']);
        proyectoConDias(Fase::Inicio, 1, atributos: ['gerente_id' => $alvaro->id]);
        proyectoConDias(Fase::Inicio, 1, atributos: ['gerente_id' => Usuario::factory()->gerente()->create(['nombre' => 'Beatriz Gerente'])->id]);
        $huerfano = proyectoConDias(Fase::Inicio, 1);
        $huerfano->gerente?->delete();

        $gerentes = array_column(app(Indicadores::class)->dePortafolio()['por_gerente'], 'gerente');

        expect($gerentes)->toBe(['Álvaro Gerente', 'Beatriz Gerente', 'Sin asignar']);
    });

    it('cuenta 0 días de espera si falta la fecha de la propuesta', function () {
        $proyecto = Proyecto::factory()->create(['estado' => EstadoProyecto::PendienteAprobacion]);

        expect(app(Indicadores::class)->deProyecto($proyecto)['dias_esperando'])->toBe(0);
    });

    it('falla con un mensaje claro si falta un umbral, en vez de poner todo en rojo', function () {
        config(['indicadores.dias_en_fase' => []]);

        expect(fn () => app(Indicadores::class)->deProyecto(proyectoConDias(Fase::Inicio, 1)))
            ->toThrow(LogicException::class, 'Falta el umbral «indicadores.dias_en_fase.amarillo»');
    });

    it('muestra en la pantalla las cifras exactas de cada fila', function () {
        $ana = Usuario::factory()->gerente()->create(['nombre' => 'Ana Gerente']);
        foreach ([1, 2, 3] as $i) {
            proyectoConDias(Fase::Planificacion, 1, atributos: ['nombre' => "Plan {$i}", 'gerente_id' => $ana->id]);
        }
        proyectoConDias(Fase::Inicio, 1, atributos: ['nombre' => 'Uno en Inicio', 'gerente_id' => $ana->id]);
        proyectoConDias(Fase::Inicio, 45, atributos: ['nombre' => 'Otro en Inicio']);
        iniciarComoSuperadmin();

        $html = preg_replace('/\s+/', ' ', (string) get(route('cmi.portafolio'))->getContent());

        expect($html)->toMatch('#<th scope="row">Inicio</th> <td> <span class="barra"[^>]*>.*?</span></span> 2 </td>#')
            ->toMatch('#<th scope="row">Planificación</th> <td> <span class="barra"[^>]*>.*?</span></span> 3 </td>#')
            ->toMatch('#<th scope="row">Ejecución</th> <td> <span class="barra"[^>]*>.*?</span></span> 0 </td>#')
            ->toMatch('#<th scope="row">Ana Gerente</th> <td> <span class="barra"[^>]*>.*?</span></span> 4 </td> <td>0</td>#');
    });

    it('usa el layout y el semáforo de la base visual en los cuadros de mando (spec 017)', function () {
        $proyecto = proyectoConDias(Fase::Planificacion, 45);
        iniciarComoSuperadmin();

        get(route('cmi.portafolio'))
            ->assertOk()
            ->assertSee('resources/css/app.css', false)
            ->assertSee('<main id="contenido"', false)
            ->assertSee('data-componente="semaforo"', false)
            ->assertDontSee('<style', false);

        get(route('proyectos.cmi', $proyecto))
            ->assertOk()
            ->assertSee('resources/css/app.css', false)
            ->assertSee('<main id="contenido"', false)
            ->assertSee('data-componente="semaforo"', false)
            ->assertDontSee('<style', false);
    });
});
