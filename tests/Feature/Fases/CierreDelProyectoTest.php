<?php

use App\Enums\EstadoEntregable;
use App\Enums\EstadoProyecto;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\Fase;
use App\Models\CorteValorGanado;
use App\Models\Entregable;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use App\Services\CierreDelProyecto;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * @param  array<string, bool>  $entregables
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario}
 */
function crearProyectoEnCierre(array $entregables = [
    'Conformidad del cliente' => false,
    'Lecciones aprendidas' => false,
    'Informe final' => false,
]): array
{
    $proyecto = Proyecto::factory()->enFase(Fase::Cierre, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador];
}

it('muestra la pantalla de Cierre con resumen frente a líneas base y EVM, y niega 403 a terceros', function () {
    [$proyecto, $gerente] = crearProyectoEnCierre();
    $ajeno = Usuario::factory()->gerente()->create();

    LineaBase::factory()->for($proyecto)->alcance()->aprobada()->create();
    LineaBase::factory()->for($proyecto)->cronograma()->aprobada()->create();
    LineaBase::factory()->for($proyecto)->costo([6000.0, 4000.0])->aprobada()->create();
    CorteValorGanado::factory()->for($proyecto)->create([
        'bac' => 10000.0,
        'pv' => 10000.0,
        'ev' => 9500.0,
        'ac' => 9800.0,
    ]);

    actingAs($gerente);
    get(route('proyectos.cierre.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Cierre')
        ->assertSeeText('Conformidad del cliente')
        ->assertSeeText('Lecciones aprendidas')
        ->assertSeeText('Informe final')
        ->assertSeeText('10,000.00')
        ->assertSeeText('0.97');

    actingAs($ajeno);
    get(route('proyectos.cierre.show', $proyecto))->assertForbidden();

    $enInicio = Proyecto::factory()->enFase(Fase::Inicio)->create();
    actingAs($enInicio->gerente);
    get(route('proyectos.cierre.show', $enInicio))
        ->assertOk()
        ->assertSeeText('El proyecto aún no se encuentra en la fase Cierre');
});

it('impide confirmar conformidad o cerrar si hay entregables sin aceptar o cambios pendientes', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoEnCierre([
        'Conformidad del cliente' => true,
        'Lecciones aprendidas' => true,
        'Informe final' => true,
    ]);
    Entregable::factory()->for($proyecto)->estado(EstadoEntregable::Presentado)->create(['nombre' => 'Módulo de pagos']);

    $servicio = app(CierreDelProyecto::class);

    expect(fn () => $servicio->confirmarConformidad($gerente, $proyecto))
        ->toThrow(ValidationException::class);

    expect(fn () => $servicio->proponerCierre($gerente, $proyecto, 'Intento'))
        ->toThrow(ValidationException::class);

    // Ahora aceptamos el entregable, pero agregamos una solicitud de cambio pendiente.
    $proyecto->entregables()->update(['estado' => EstadoEntregable::Aceptado->value]);
    SolicitudCambio::factory()->for($proyecto)->create(['estado' => EstadoSolicitudCambio::Propuesta]);

    expect(fn () => $servicio->confirmarConformidad($gerente, $proyecto))
        ->toThrow(ValidationException::class);

    actingAs($gerente);
    post(route('proyectos.cierre.proponer', $proyecto), ['comentario' => 'Cerrar'])
        ->assertSessionHasErrors('cierre');

    // Tampoco puede aprobarse cierre si alguien dejó estado pendiente con cambios abiertos.
    $proyecto->update(['estado' => EstadoProyecto::PendienteAprobacion->value]);
    expect(fn () => $servicio->aprobarCierre($aprobador, $proyecto, 'Aprobar'))
        ->toThrow(ValidationException::class);
});

it('confirma conformidad, registra y quita lecciones aprendidas y muestra lecciones de otros proyectos', function () {
    [$proyecto, $gerente] = crearProyectoEnCierre();
    Entregable::factory()->for($proyecto)->estado(EstadoEntregable::Aceptado)->create(['nombre' => 'Entrega 1']);

    // Otro proyecto del mismo gerente: sus lecciones se ven; las de un proyecto ajeno, no.
    $otroProyecto = Proyecto::factory()->enFase(Fase::Cierre)->create(['nombre' => 'Proyecto Anterior', 'gerente_id' => $gerente->id]);
    $otraLeccion = LeccionAprendida::factory()->for($otroProyecto)->create([
        'descripcion' => 'Definir criterios de aceptación desde el inicio.',
    ]);
    LeccionAprendida::factory()->for(Proyecto::factory()->create())->create(['descripcion' => 'Lección de un proyecto ajeno.']);

    actingAs($gerente);
    post(route('proyectos.cierre.conformidad', $proyecto))
        ->assertRedirect(route('proyectos.cierre.show', $proyecto));

    expect(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))
        ->not->toContain('conformidad-del-cliente');

    post(route('proyectos.cierre.lecciones.store', $proyecto), [
        'descripcion' => 'Validar entregas parciales cada sprint con el cliente.',
    ])->assertRedirect(route('proyectos.cierre.show', $proyecto));

    $leccion = $proyecto->lecciones()->first();
    expect($leccion)->not->toBeNull()
        ->and($leccion?->usuario_id)->toBe($gerente->id)
        ->and($leccion?->fase)->toBe(Fase::Cierre)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->not->toContain('lecciones-aprendidas');

    get(route('proyectos.cierre.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Validar entregas parciales cada sprint con el cliente.')
        ->assertSeeText('Definir criterios de aceptación desde el inicio.')
        ->assertDontSeeText('Lección de un proyecto ajeno.');

    // Una lección de otro proyecto en la URL da 404.
    delete(route('proyectos.cierre.lecciones.destroy', [$proyecto, $otraLeccion]))->assertNotFound();

    delete(route('proyectos.cierre.lecciones.destroy', [$proyecto, $leccion]))
        ->assertRedirect(route('proyectos.cierre.show', $proyecto));

    expect($proyecto->lecciones()->count())->toBe(0)
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'clave'))->toContain('lecciones-aprendidas')
        ->and(RegistroAuditoria::query()->where('entidad', 'leccion')->count())->toBe(2);
});

it('guarda el informe final, cierra y archiva en solo lectura manteniendo visibilidad en portafolio', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoEnCierre();
    Entregable::factory()->for($proyecto)->estado(EstadoEntregable::Aceptado)->create();
    SolicitudCambio::factory()->for($proyecto)->aprobada()->create();

    actingAs($gerente);
    post(route('proyectos.cierre.conformidad', $proyecto))->assertRedirect();
    post(route('proyectos.cierre.lecciones.store', $proyecto), [
        'descripcion' => 'Documentar riesgos tempranos.',
    ])->assertRedirect();

    put(route('proyectos.cierre.informe.guardar', $proyecto), [
        'comparacion_alcance' => 'Se entregaron todos los paquetes aprobados.',
        'comparacion_plazo' => 'Cierre con 2 días de adelanto.',
        'comparacion_costo' => 'Ejecución dentro del BAC (CPI 1.02).',
        'comparacion_calidad' => 'Cero defectos críticos en producción.',
    ])->assertRedirect(route('proyectos.cierre.show', $proyecto));

    $proyecto->refresh();
    expect($proyecto->informe_final)->not->toBeNull()
        ->and($proyecto->informe_final['comparacion_costo'] ?? null)->toBe('Ejecución dentro del BAC (CPI 1.02).')
        ->and($proyecto->entregablesPendientes())->toBe([]);

    post(route('proyectos.cierre.proponer', $proyecto), [
        'comentario' => 'Todo listo para el cierre formal.',
    ])->assertRedirect(route('proyectos.cierre.show', $proyecto));

    expect($proyecto->fresh()?->estado)->toBe(EstadoProyecto::PendienteAprobacion);

    // Solo el Aprobador puede aprobar el cierre.
    expect(fn () => app(CierreDelProyecto::class)->aprobarCierre($gerente, $proyecto->fresh() ?? $proyecto, 'No'))
        ->toThrow(AuthorizationException::class);

    actingAs($aprobador);
    post(route('proyectos.cierre.aprobar', $proyecto), [
        'comentario' => 'Cierre formal aceptado.',
    ])->assertRedirect(route('proyectos.cierre.show', $proyecto));

    $proyecto->refresh();
    expect($proyecto->estado)->toBe(EstadoProyecto::Archivado)
        ->and($proyecto->estaArchivado())->toBeTrue();

    // Sigue visible en el portafolio, pero rechaza ediciones (403).
    actingAs($gerente);
    get(route('proyectos.index'))->assertOk()->assertSeeText($proyecto->nombre);
    get(route('proyectos.cierre.show', $proyecto))->assertOk()->assertSeeText('El proyecto está archivado');
    put(route('proyectos.cierre.informe.guardar', $proyecto), [
        'comparacion_alcance' => 'Intento',
        'comparacion_plazo' => 'Intento',
        'comparacion_costo' => 'Intento',
        'comparacion_calidad' => 'Intento',
    ])->assertForbidden();
    post(route('proyectos.cierre.lecciones.store', $proyecto), ['descripcion' => 'Tarde'])->assertForbidden();
});

it('valida los campos de lección e informe final en español', function () {
    [$proyecto, $gerente] = crearProyectoEnCierre();

    actingAs($gerente);
    post(route('proyectos.cierre.lecciones.store', $proyecto), ['descripcion' => ''])
        ->assertSessionHasErrors('descripcion');

    put(route('proyectos.cierre.informe.guardar', $proyecto), [
        'comparacion_alcance' => '',
        'comparacion_plazo' => '',
        'comparacion_costo' => '',
        'comparacion_calidad' => '',
    ])->assertSessionHasErrors([
        'comparacion_alcance',
        'comparacion_plazo',
        'comparacion_costo',
        'comparacion_calidad',
    ]);
});
