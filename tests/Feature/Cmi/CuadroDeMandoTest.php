<?php

use App\Enums\Fase;
use App\Models\CorteValorGanado;
use App\Models\LineaBase;
use App\Models\Proyecto;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('muestra las cuatro perspectivas en el CMI del proyecto, con el CPI del último corte', function () {
    [$proyecto, $gerente] = proyectoEnTrabajo(Fase::SeguimientoYControl);
    CorteValorGanado::factory()->for($proyecto)->create(['bac' => 10000.0, 'pv' => 5000.0, 'ev' => 4000.0, 'ac' => 5000.0]);

    actingAs($gerente);
    get(route('proyectos.cmi', $proyecto))
        ->assertOk()
        ->assertSeeInOrder(['Financiera', 'Cliente e interesados', 'Procesos internos', 'Aprendizaje y crecimiento'])
        ->assertSeeText('0.80')
        ->assertSeeText('Imprimir o guardar en PDF');
});

it('muestra el ranking de salud y el presupuesto total frente al ejecutado en el CMI del portafolio', function () {
    iniciarComoSuperadmin();
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->create(['nombre' => 'Portal de clientes']);
    LineaBase::factory()->for($proyecto)->costo([6000.0, 4000.0])->aprobada()->create();

    get(route('cmi.portafolio'))
        ->assertOk()
        ->assertSeeText('Ranking de salud de los proyectos activos')
        ->assertSeeText('Portal de clientes')
        ->assertSeeText('$10,000.00');
});
