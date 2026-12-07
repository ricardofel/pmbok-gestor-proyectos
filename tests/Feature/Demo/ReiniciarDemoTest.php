<?php

use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\artisan;

/**
 * @return array{usuarios: int, proyectos: int, membresias: int, bitacora: int}
 */
function conteosDeLaDemo(): array
{
    return [
        'usuarios' => Usuario::query()->count(),
        'proyectos' => Proyecto::query()->count(),
        'membresias' => Membresia::query()->count(),
        'bitacora' => RegistroAuditoria::query()->count(),
    ];
}

it('dos reinicios seguidos dejan los mismos datos (FR-005)', function () {
    Artisan::call('demo:reiniciar', ['--force' => true]);
    $primera = conteosDeLaDemo();

    Artisan::call('demo:reiniciar', ['--force' => true]);

    expect(conteosDeLaDemo())->toBe($primera)
        ->and($primera['usuarios'])->toBe(19)
        ->and($primera['proyectos'])->toBe(5);
});

it('borra lo creado a mano', function () {
    Artisan::call('demo:reiniciar', ['--force' => true]);
    Proyecto::factory()->create(['nombre' => 'Creado a mano']);

    Artisan::call('demo:reiniciar', ['--force' => true]);

    expect(Proyecto::query()->where('nombre', 'Creado a mano')->exists())->toBeFalse();
});

it('sin --force pide confirmación y, si la respuesta es no, no toca nada', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Se queda']);

    artisan('demo:reiniciar')
        ->expectsConfirmation('Esto borra TODOS los datos y carga la demo. ¿Seguir?', 'no')
        ->expectsOutputToContain('No se ha cambiado nada.')
        ->assertExitCode(1);

    expect($proyecto->fresh())->not->toBeNull()
        ->and(Usuario::query()->where('correo', 'superadmin@example.com')->exists())->toBeFalse();
});

it('termina con un resumen de usuarios, proyectos y salud', function () {
    artisan('demo:reiniciar', ['--force' => true])
        ->expectsOutputToContain('Demo lista')
        ->expectsOutputToContain('Superadmin: 1 · Gerentes de proyecto: 3 · Aprobadores: 5 · Miembros: 10')
        ->expectsOutputToContain('Seguimiento y control')
        ->expectsOutputToContain('README.md')
        ->assertExitCode(0);
});
