<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Nivel;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\InicioDelProyecto;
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
function crearProyectoEnInicio(array $entregables = ['Acta de constitución' => true]): array
{
    $proyecto = Proyecto::factory()->enFase(Fase::Inicio, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador];
}

/**
 * @param  array<string, mixed>  $sobrescribir
 * @return array<string, mixed>
 */
function datosDeActaValidos(array $sobrescribir = []): array
{
    return array_merge([
        'objetivo' => 'Digitalizar el control de proyectos de la PMO.',
        'justificacion' => 'Reducir retrasos y unificar indicadores.',
        'alcance_alto_nivel' => 'Gestión de portafolio, fases y tablero de control.',
        'presupuesto_preliminar' => 15000.50,
        'fecha_inicio' => '2026-12-10',
        'fecha_fin' => '2027-04-30',
        'supuestos' => 'Disponibilidad semanal del sponsor.',
        'restricciones' => 'Presupuesto máximo aprobado para el semestre.',
    ], $sobrescribir);
}

it('muestra la pantalla de Inicio a quienes tienen acceso y la niega con 403 a terceros', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoEnInicio([
        'Acta de constitución' => false,
        'Registro de interesados' => false,
    ]);
    $ajeno = Usuario::factory()->gerente()->create();

    actingAs($gerente);
    get(route('proyectos.inicio.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Inicio')
        ->assertSeeText('Acta de constitución')
        ->assertSeeText('Registro de interesados');

    actingAs($aprobador);
    get(route('proyectos.inicio.show', $proyecto))->assertOk();

    actingAs($ajeno);
    get(route('proyectos.inicio.show', $proyecto))->assertForbidden();
});

it('guarda y edita el acta de constitución desde la pantalla y por servicio, la audita y la deja pendiente de aprobación', function () {
    [$proyecto, $gerente] = crearProyectoEnInicio([
        'Acta de constitución' => false,
        'Registro de interesados' => false,
    ]);
    $servicio = app(InicioDelProyecto::class);

    actingAs($gerente);
    put(route('proyectos.inicio.acta.guardar', $proyecto), datosDeActaValidos())
        ->assertRedirect(route('proyectos.inicio.show', $proyecto));
    $proyecto->refresh();

    expect($proyecto->acta)->not->toBeNull()
        ->and($proyecto->acta['objetivo'] ?? null)->toBe('Digitalizar el control de proyectos de la PMO.')
        ->and($proyecto->acta['presupuesto_preliminar'] ?? null)->toBe(15000.5)
        ->and($proyecto->acta['aprobada'] ?? null)->toBeFalse()
        ->and($proyecto->acta['aprobacion'] ?? null)->toBeNull()
        ->and(RegistroAuditoria::query()->where('entidad', 'acta')->where('accion', AccionAuditoria::Edicion->value)->count())->toBe(1);

    $servicio->guardarActa($gerente, $proyecto, datosDeActaValidos(['objetivo' => 'Objetivo actualizado']));
    $registro = RegistroAuditoria::query()->where('entidad', 'acta')->latest('fecha')->first();

    expect($proyecto->fresh()?->acta['objetivo'] ?? null)->toBe('Objetivo actualizado')
        ->and($registro?->valor_anterior['objetivo'] ?? null)->toBe('Digitalizar el control de proyectos de la PMO.')
        ->and($registro?->valor_nuevo['objetivo'] ?? null)->toBe('Objetivo actualizado');
});

it('valida los campos del acta por pantalla y muestra errores por campo en español', function () {
    [$proyecto, $gerente] = crearProyectoEnInicio();

    actingAs($gerente);
    put(route('proyectos.inicio.acta.guardar', $proyecto), [
        'objetivo' => '',
        'justificacion' => '',
        'alcance_alto_nivel' => '',
        'presupuesto_preliminar' => -50,
        'fecha_inicio' => '2027-05-01',
        'fecha_fin' => '2027-01-01',
        'supuestos' => '',
        'restricciones' => '',
    ])->assertSessionHasErrors([
        'objetivo',
        'justificacion',
        'alcance_alto_nivel',
        'presupuesto_preliminar',
        'fecha_fin',
        'supuestos',
        'restricciones',
    ]);
});

it('permite al Aprobador aprobar el acta, audita y marca el entregable obligatorio', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoEnInicio([
        'Acta de constitución' => false,
        'Registro de interesados' => false,
    ]);
    $servicio = app(InicioDelProyecto::class);
    $servicio->guardarActa($gerente, $proyecto, datosDeActaValidos());

    actingAs($aprobador);
    post(route('proyectos.inicio.acta.aprobar', $proyecto), [
        'comentario' => 'Alineado con los objetivos estratégicos.',
    ])->assertRedirect(route('proyectos.inicio.show', $proyecto));

    $proyecto->refresh();
    $pendientes = array_column($proyecto->entregablesPendientes(), 'clave');

    expect($proyecto->acta['aprobada'] ?? null)->toBeTrue()
        ->and($proyecto->acta['aprobacion']['usuario_id'] ?? null)->toBe($aprobador->id)
        ->and($proyecto->acta['aprobacion']['comentario'] ?? null)->toBe('Alineado con los objetivos estratégicos.')
        ->and($pendientes)->not->toContain('acta-de-constitucion')
        ->and($pendientes)->toContain('registro-de-interesados')
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::AprobacionActa->value)->count())->toBe(1);
});

it('niega aprobar el acta a quien no es Aprobador del proyecto (403) y desmarca si se reedita', function () {
    [$proyecto, $gerente, $aprobador] = crearProyectoEnInicio([
        'Acta de constitución' => false,
        'Registro de interesados' => false,
    ]);
    $miembro = Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario;
    $superadmin = Usuario::factory()->superadmin()->create();
    $servicio = app(InicioDelProyecto::class);

    $servicio->guardarActa($gerente, $proyecto, datosDeActaValidos());

    expect(fn () => $servicio->aprobarActa($gerente, $proyecto, 'Intento propio'))
        ->toThrow(AuthorizationException::class);

    actingAs($gerente);
    post(route('proyectos.inicio.acta.aprobar', $proyecto), ['comentario' => 'Ok'])->assertForbidden();

    actingAs($miembro);
    post(route('proyectos.inicio.acta.aprobar', $proyecto), ['comentario' => 'Ok'])->assertForbidden();

    actingAs($superadmin);
    post(route('proyectos.inicio.acta.aprobar', $proyecto), ['comentario' => 'Ok'])->assertForbidden();

    // Si se aprueba y luego el gerente edita el acta, pierde la aprobación y vuelve a pendiente.
    $servicio->aprobarActa($aprobador, $proyecto, 'Aprobada');
    $servicio->guardarActa($gerente, $proyecto->fresh() ?? $proyecto, datosDeActaValidos(['objetivo' => 'Nuevo objetivo']));

    $proyecto->refresh();
    expect($proyecto->acta['aprobada'] ?? null)->toBeFalse()
        ->and(array_column($proyecto->entregablesPendientes(), 'clave'))->toContain('acta-de-constitucion');
});

it('impide aprobar un acta que aún no ha sido redactada', function () {
    [$proyecto, , $aprobador] = crearProyectoEnInicio();

    expect(fn () => app(InicioDelProyecto::class)->aprobarActa($aprobador, $proyecto, 'Sin acta'))
        ->toThrow(ValidationException::class);
});

it('registra, edita y quita interesados, actualiza la matriz 2x2 y el entregable obligatorio', function () {
    [$proyecto, $gerente] = crearProyectoEnInicio([
        'Acta de constitución' => false,
        'Registro de interesados' => false,
    ]);

    actingAs($gerente);
    post(route('proyectos.inicio.interesados.store', $proyecto), [
        'nombre' => 'Elena Torres',
        'rol' => 'Sponsor',
        'poder' => Nivel::Alto->value,
        'interes' => Nivel::Alto->value,
        'estrategia' => 'Gestionar de cerca',
    ])->assertRedirect(route('proyectos.inicio.show', $proyecto));

    $proyecto->refresh();
    $interesadoId = $proyecto->interesados[0]['id'];

    expect($proyecto->interesados)->toHaveCount(1)
        ->and(array_column($proyecto->entregablesPendientes(), 'clave'))->not->toContain('registro-de-interesados');

    get(route('proyectos.inicio.show', $proyecto))
        ->assertOk()
        ->assertSeeText('Elena Torres')
        ->assertSeeText('Sponsor')
        ->assertSeeText('Poder alto · Interés alto');

    put(route('proyectos.inicio.interesados.update', [$proyecto, $interesadoId]), [
        'nombre' => 'Elena Torres',
        'rol' => 'Sponsor ejecutivo',
        'poder' => Nivel::Alto->value,
        'interes' => Nivel::Bajo->value,
        'estrategia' => 'Mantener satisfecha',
    ])->assertRedirect(route('proyectos.inicio.show', $proyecto));

    expect($proyecto->fresh()?->interesados[0]['rol'] ?? null)->toBe('Sponsor ejecutivo');

    delete(route('proyectos.inicio.interesados.destroy', [$proyecto, $interesadoId]))
        ->assertRedirect(route('proyectos.inicio.show', $proyecto));

    $proyecto->refresh();
    expect($proyecto->interesados)->toBe([])
        ->and(array_column($proyecto->entregablesPendientes(), 'clave'))->toContain('registro-de-interesados')
        ->and(RegistroAuditoria::query()->where('entidad', 'interesado')->count())->toBe(3);
});

it('impide editar Inicio en proyectos archivados o en otra fase', function () {
    $archivado = Proyecto::factory()->enFase(Fase::Inicio)->archivado()->create();
    $enPlanificacion = Proyecto::factory()->enFase(Fase::Planificacion)->create();

    actingAs($archivado->gerente);
    put(route('proyectos.inicio.acta.guardar', $archivado), datosDeActaValidos())->assertForbidden();

    expect(fn () => app(InicioDelProyecto::class)->guardarActa($enPlanificacion->gerente, $enPlanificacion, datosDeActaValidos()))
        ->toThrow(ValidationException::class);

    $enEspera = Proyecto::factory()->enFase(Fase::Inicio)->state(['estado' => EstadoProyecto::PendienteAprobacion])->create();
    expect(fn () => app(InicioDelProyecto::class)->guardarActa($enEspera->gerente, $enEspera, datosDeActaValidos()))
        ->toThrow(ValidationException::class);

    actingAs($enEspera->gerente);
    delete(route('proyectos.inicio.interesados.destroy', [$enEspera, 'inexistente']))->assertSessionHasErrors('interesados');
});

it('responde 404 al editar o eliminar un interesado inexistente en Inicio en curso', function () {
    [$proyecto, $gerente] = crearProyectoEnInicio();

    actingAs($gerente);
    put(route('proyectos.inicio.interesados.update', [$proyecto, 'no-existe']), [
        'nombre' => 'Alguien',
        'rol' => 'Rol',
        'poder' => Nivel::Bajo->value,
        'interes' => Nivel::Bajo->value,
        'estrategia' => 'Monitorear',
    ])->assertNotFound();

    delete(route('proyectos.inicio.interesados.destroy', [$proyecto, 'no-existe']))->assertNotFound();
});
