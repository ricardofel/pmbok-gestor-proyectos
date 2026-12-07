<?php

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Fases;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Un proyecto en la fase indicada, con un Aprobador activo, y quién lo gestiona y lo aprueba.
 *
 * @param  array<string, bool>  $entregables
 * @return array{0: Proyecto, 1: Usuario, 2: Usuario}
 */
function proyectoConAprobador(Fase $fase = Fase::Inicio, array $entregables = ['Acta de constitución' => true]): array
{
    $proyecto = Proyecto::factory()->enFase($fase, $entregables)->create();
    $aprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;

    return [$proyecto, $proyecto->gerente, $aprobador];
}

function errorDeFase(Closure $accion): string
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return (string) collect($error->errors())->flatten()->first();
    }

    throw new LogicException('Se esperaba un error de validación.');
}

it('marca y desmarca un entregable de la fase actual y lo registra en la bitácora', function () {
    [$proyecto, $gerente] = proyectoConAprobador(entregables: ['Acta de constitución' => false]);
    $fases = app(Fases::class);

    $fases->marcarEntregable($gerente, $proyecto, 'acta-de-constitucion', true);
    expect($proyecto->fresh()?->entregablesPendientes())->toBe([]);

    $fases->marcarEntregable($gerente, $proyecto, 'acta-de-constitucion', false);
    expect($proyecto->fresh()?->entregablesPendientes())->toHaveCount(1)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::EntregableCompletado->value)->count())->toBe(1)
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::EntregablePendiente->value)->count())->toBe(1);
});

it('no marca un entregable que la fase actual no tiene', function () {
    [$proyecto, $gerente] = proyectoConAprobador();

    expect(errorDeFase(fn () => app(Fases::class)->marcarEntregable($gerente, $proyecto, 'no-existe', true)))
        ->toBe('La fase actual no tiene ese entregable obligatorio.');
});

it('rechaza la propuesta si faltan entregables y dice cuáles (FR-009, SC-002)', function () {
    [$proyecto, $gerente] = proyectoConAprobador(entregables: ['Acta de constitución' => false, 'Registro de interesados' => false, 'Hecho' => true]);

    expect(errorDeFase(fn () => app(Fases::class)->proponerAvance($gerente, $proyecto, null)))
        ->toBe('Faltan entregables obligatorios: Acta de constitución, Registro de interesados.')
        ->and($proyecto->fresh()?->estado)->toBe(EstadoProyecto::EnCurso);
});

it('rechaza la propuesta si el proyecto no tiene ningún Aprobador activo (ADR-004)', function (bool $conAprobadorInactivo) {
    $proyecto = Proyecto::factory()->create();

    if ($conAprobadorInactivo) {
        Membresia::factory()->aprobador()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => Usuario::factory()->inactivo()->create()->id,
        ]);
    }

    expect(errorDeFase(fn () => app(Fases::class)->proponerAvance($proyecto->gerente, $proyecto, null)))
        ->toBe('Asigna al menos un Aprobador al proyecto antes de proponer el avance.');
})->with(['sin Aprobador' => false, 'con un Aprobador desactivado' => true]);

it('propone el avance: queda esperando aprobación y en la bitácora', function () {
    [$proyecto, $gerente] = proyectoConAprobador();

    app(Fases::class)->proponerAvance($gerente, $proyecto, 'Listo para planificar');

    $proyecto->refresh();
    expect($proyecto->estado)->toBe(EstadoProyecto::PendienteAprobacion)
        ->and($proyecto->faseEnCurso()['propuesta'])->toMatchArray(['usuario_id' => $gerente->id, 'comentario' => 'Listo para planificar'])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::PropuestaAvance->value)->exists())->toBeTrue();
});

it('aprueba: guarda fecha, Aprobador y comentario, y empieza la fase siguiente con su plantilla (FR-011, FR-012)', function () {
    plantillaDeFase(Fase::Planificacion, ['Plan del proyecto', 'Registro de riesgos']);
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();
    $fases = app(Fases::class);
    $fases->proponerAvance($gerente, $proyecto, null);

    $fases->aprobarAvance($aprobador, $proyecto, 'Conforme');

    $proyecto->refresh();
    $inicio = $proyecto->datosDeFase(Fase::Inicio);
    expect($proyecto->fase_actual)->toBe(Fase::Planificacion)
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($inicio['completada'])->toBeTrue()
        ->and($inicio['propuesta'])->toBeNull()
        ->and($inicio['aprobaciones'])->toHaveCount(1)
        ->and($inicio['aprobaciones'][0])->toMatchArray(['usuario_id' => $aprobador->id, 'comentario' => 'Conforme', 'aprobada' => true])
        ->and($inicio['aprobaciones'][0]['fecha'])->not->toBeEmpty()
        ->and($proyecto->faseEnCurso()['fecha_inicio'])->not->toBeNull()
        ->and(array_column($proyecto->entregablesPendientes(), 'nombre'))->toBe(['Plan del proyecto', 'Registro de riesgos']);

    $registro = RegistroAuditoria::query()->where('accion', AccionAuditoria::AprobacionAvance->value)->firstOrFail();
    expect($registro->usuario_id)->toBe($aprobador->id)
        ->and($registro->valor_anterior)->toMatchArray(['fase_actual' => 'inicio'])
        ->and($registro->valor_nuevo)->toMatchArray(['fase_actual' => 'planificacion', 'comentario' => 'Conforme']);
});

it('rechaza: sigue en la misma fase, en curso, con el rechazo guardado', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();
    $fases = app(Fases::class);
    $fases->proponerAvance($gerente, $proyecto, null);

    $fases->rechazarAvance($aprobador, $proyecto, 'Falta revisar el acta');

    $proyecto->refresh();
    expect($proyecto->fase_actual)->toBe(Fase::Inicio)
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($proyecto->faseEnCurso()['completada'])->toBeFalse()
        ->and($proyecto->faseEnCurso()['aprobaciones'][0])->toMatchArray(['comentario' => 'Falta revisar el acta', 'aprobada' => false])
        ->and(RegistroAuditoria::query()->where('accion', AccionAuditoria::RechazoAvance->value)->exists())->toBeTrue();
});

it('archiva el proyecto al aprobar el Cierre (FR-012, FR-013)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador(Fase::Cierre, ['Informe final' => true]);
    $fases = app(Fases::class);
    $fases->proponerAvance($gerente, $proyecto, null);

    $fases->aprobarAvance($aprobador, $proyecto, 'Proyecto cerrado');

    $proyecto->refresh();
    expect($proyecto->estado)->toBe(EstadoProyecto::Archivado)
        ->and($proyecto->fase_actual)->toBe(Fase::Cierre)
        ->and($proyecto->faseEnCurso()['completada'])->toBeTrue()
        ->and(errorDeFase(fn () => $fases->marcarEntregable($gerente, $proyecto, 'informe-final', false)))
        ->toBe('El proyecto está archivado y ya no admite cambios.');
});

it('solo aplica la primera de dos decisiones simultáneas (FR-014, SC-004)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();
    $otroAprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;
    app(Fases::class)->proponerAvance($gerente, $proyecto, null);
    $copiaLeidaAntes = Proyecto::query()->findOrFail($proyecto->id);

    app(Fases::class)->aprobarAvance($aprobador, $proyecto, 'Primero');

    expect(errorDeFase(fn () => app(Fases::class)->rechazarAvance($otroAprobador, $copiaLeidaAntes, 'Tarde')))
        ->toBe('El proyecto ha cambiado mientras tanto. Recarga la página y vuelve a intentarlo.');

    $proyecto->refresh();
    expect($proyecto->fase_actual)->toBe(Fase::Planificacion)
        ->and($proyecto->datosDeFase(Fase::Inicio)['aprobaciones'])->toHaveCount(1);
});

it('mientras espera la decisión no deja marcar entregables ni volver a proponer', function () {
    [$proyecto, $gerente] = proyectoConAprobador();
    $fases = app(Fases::class);
    $fases->proponerAvance($gerente, $proyecto, null);
    $mensaje = 'El avance espera la decisión del Aprobador: mientras tanto no se pueden cambiar los entregables ni volver a proponer.';

    expect(errorDeFase(fn () => $fases->marcarEntregable($gerente, $proyecto, 'acta-de-constitucion', false)))->toBe($mensaje)
        ->and(errorDeFase(fn () => $fases->proponerAvance($gerente, $proyecto, null)))->toBe($mensaje);
});

it('no decide si no hay propuesta pendiente', function () {
    [$proyecto, , $aprobador] = proyectoConAprobador();

    expect(errorDeFase(fn () => app(Fases::class)->aprobarAvance($aprobador, $proyecto, 'Sí')))
        ->toBe('No hay ninguna propuesta de avance pendiente.');
});

it('vuelve a comprobar los entregables al aprobar (ADR-004)', function () {
    [$proyecto, , $aprobador] = proyectoConAprobador(entregables: ['Acta de constitución' => false]);
    $proyecto->update(['estado' => EstadoProyecto::PendienteAprobacion]);

    expect(errorDeFase(fn () => app(Fases::class)->aprobarAvance($aprobador, $proyecto, 'Sí')))
        ->toBe('Faltan entregables obligatorios: Acta de constitución.');
});

it('no deja proponer a quien no es el gerente ni decidir a quien no es Aprobador', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();
    $fases = app(Fases::class);

    expect(fn () => $fases->proponerAvance($aprobador, $proyecto, null))->toThrow(AuthorizationException::class);

    $fases->proponerAvance($gerente, $proyecto, null);

    expect(fn () => $fases->aprobarAvance($gerente, $proyecto, 'Me apruebo'))->toThrow(AuthorizationException::class)
        ->and(fn () => $fases->aprobarAvance(Usuario::factory()->superadmin()->create(), $proyecto, 'Sí'))->toThrow(AuthorizationException::class);
});

it('muestra las 5 fases, la actual y lo que falta para avanzar (FR-007)', function () {
    [$proyecto, $gerente] = proyectoConAprobador(Fase::Planificacion, ['Plan del proyecto' => true, 'Registro de riesgos' => false]);
    actingAs($gerente);

    get(route('proyectos.show', $proyecto))
        ->assertOk()
        ->assertSeeInOrder(['Inicio', 'completada', 'Planificación', 'fase actual', 'Ejecución', 'por venir', 'Cierre', 'por venir'])
        ->assertSeeText('Para avanzar falta: Registro de riesgos.')
        ->assertSeeText('Se completa desde la pantalla de la fase.')
        ->assertSeeText('Proponer el paso a Ejecución');
});

it('recorre propuesta y aprobación por HTTP', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();

    actingAs($gerente);
    post(route('proyectos.avance.proponer', $proyecto), ['comentario' => 'Listo'])
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHas('aviso', 'Avance propuesto. Ahora debe decidirlo un Aprobador.');

    actingAs($aprobador);
    get(route('proyectos.show', $proyecto))->assertSeeText('Aprobar el avance')->assertSeeText('Rechazar');
    post(route('proyectos.avance.aprobar', $proyecto), ['comentario' => ''])->assertSessionHasErrors('comentario');
    post(route('proyectos.avance.aprobar', $proyecto), ['comentario' => 'Conforme'])
        ->assertSessionHas('aviso', 'Avance aprobado. El proyecto está en Planificación.');

    get(route('proyectos.show', $proyecto))->assertSeeInOrder(['Historial de decisiones', 'Inicio', $aprobador->nombre, 'Aprobado', 'Conforme']);
});

it('marca un entregable por HTTP y muestra el error de propuesta con pendientes', function () {
    [$proyecto, $gerente] = proyectoConAprobador(entregables: ['Documento propio' => false]);
    actingAs($gerente);

    post(route('proyectos.avance.proponer', $proyecto))
        ->assertSessionHasErrors(['avance' => 'Faltan entregables obligatorios: Documento propio.']);

    post(route('proyectos.entregables.marcar', [$proyecto, 'documento-propio']), ['completado' => '1'])
        ->assertSessionHas('aviso', 'Entregable marcado como completado.');
    expect($proyecto->fresh()?->entregablesPendientes())->toBe([]);

    // Los que marcan las pantallas de cada fase no se marcan a mano.
    post(route('proyectos.entregables.marcar', [$proyecto, 'acta-de-constitucion']), ['completado' => '1'])
        ->assertSessionHas('error', 'Este entregable se completa solo desde la pantalla de su fase.');
});

it('niega con 403 proponer a quien no es el gerente y decidir a quien no es Aprobador (historia 2, escenario 7)', function (string $papel, string $ruta) {
    [$proyecto] = proyectoConAprobador();
    $proyecto->update(['estado' => EstadoProyecto::PendienteAprobacion]);

    $usuario = match ($papel) {
        'gerente' => $proyecto->gerente,
        'superadmin' => Usuario::factory()->superadmin()->create(),
        'miembro' => Membresia::factory()->miembro()->create(['proyecto_id' => $proyecto->id])->usuario,
        default => throw new LogicException("Papel desconocido: {$papel}"),
    };
    actingAs($usuario);

    post(route($ruta, $proyecto), ['comentario' => 'Intento'])->assertForbidden();
})->with([
    'el gerente no aprueba' => ['gerente', 'proyectos.avance.aprobar'],
    'el gerente no rechaza' => ['gerente', 'proyectos.avance.rechazar'],
    'el Superadmin no aprueba' => ['superadmin', 'proyectos.avance.aprobar'],
    'el Superadmin no propone' => ['superadmin', 'proyectos.avance.proponer'],
    'un Miembro no aprueba' => ['miembro', 'proyectos.avance.aprobar'],
    'un Miembro no propone' => ['miembro', 'proyectos.avance.proponer'],
]);

it('muestra un proyecto archivado en solo lectura', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Cierre, ['Informe final' => true])->archivado()->create();
    actingAs($proyecto->gerente);

    get(route('proyectos.show', $proyecto))
        ->assertOk()
        ->assertSeeText('El proyecto está archivado')
        ->assertDontSeeText('Marcar como pendiente')
        ->assertDontSeeText('Proponer');

    post(route('proyectos.avance.proponer', $proyecto))->assertForbidden();
});

it('no aplica una decisión leída antes de que la propuesta se rechazara y se volviera a proponer (FR-014)', function () {
    [$proyecto, $gerente, $aprobador] = proyectoConAprobador();
    $otroAprobador = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id])->usuario;
    $fases = app(Fases::class);
    $fases->proponerAvance($gerente, $proyecto, 'Primera propuesta');
    $copiaLeidaAntes = Proyecto::query()->findOrFail($proyecto->id);

    $fases->rechazarAvance($otroAprobador, $proyecto, 'Todavía no');
    $fases->proponerAvance($gerente, $proyecto, 'Segunda propuesta');

    expect(errorDeFase(fn () => $fases->aprobarAvance($aprobador, $copiaLeidaAntes, 'Vale')))
        ->toBe('El proyecto ha cambiado mientras tanto. Recarga la página y vuelve a intentarlo.')
        ->and($proyecto->fresh()?->fase_actual)->toBe(Fase::Inicio);
});

it('no pierde la marca de un entregable hecha desde otra pestaña', function () {
    [$proyecto, $gerente] = proyectoConAprobador(entregables: ['Acta de constitución' => false, 'Registro de interesados' => false]);
    $otraPestana = Proyecto::query()->findOrFail($proyecto->id);
    $fases = app(Fases::class);

    $fases->marcarEntregable($gerente, $proyecto, 'acta-de-constitucion', true);

    expect(errorDeFase(fn () => $fases->marcarEntregable($gerente, $otraPestana, 'registro-de-interesados', true)))
        ->toBe('El proyecto ha cambiado mientras tanto. Recarga la página y vuelve a intentarlo.')
        ->and(array_column($proyecto->fresh()?->entregablesPendientes() ?? [], 'nombre'))->toBe(['Registro de interesados']);
});

it('niega con 403 cambiar el equipo o los entregables de un proyecto archivado, y decidir sobre él', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Cierre, ['Informe final' => true])->archivado()->create();
    $membresia = Membresia::factory()->aprobador()->create(['proyecto_id' => $proyecto->id]);

    actingAs($proyecto->gerente);
    post(route('proyectos.miembros.store', $proyecto), ['usuario_id' => Usuario::factory()->create()->id, 'rol' => 'miembro'])->assertForbidden();
    post(route('proyectos.entregables.marcar', [$proyecto, 'informe-final']), ['completado' => '0'])->assertForbidden();

    actingAs($membresia->usuario);
    post(route('proyectos.avance.aprobar', $proyecto), ['comentario' => 'Sí'])->assertForbidden();
});
