<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Enums\RolProyecto;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\Indicadores;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

/**
 * Devuelve la base de datos al estado inicial de la demo (spec 013, FR-005 y
 * contracts/comando-demo-reiniciar.md): borra la base, vuelve a migrar y siembra la demo.
 * No se bloquea por entorno: el README advierte que no se usa en producción.
 */
final class ReiniciarDemo extends Command
{
    protected $signature = 'demo:reiniciar {--force : No pide confirmación (ensayos y CI)}';

    protected $description = 'Borra todos los datos y carga los datos de demostración';

    public function handle(Indicadores $indicadores): int
    {
        if (! $this->option('force') && ! $this->confirm('Esto borra TODOS los datos y carga la demo. ¿Seguir?')) {
            $this->warn('No se ha cambiado nada.');

            return self::FAILURE;
        }

        $inicio = microtime(true);

        $resultado = $this->call('migrate:fresh', ['--force' => true, '--seed' => true, '--seeder' => DemoSeeder::class]);

        if ($resultado !== self::SUCCESS) {
            $this->error('No se pudo reiniciar la demo: falló la migración o la siembra.');

            return self::FAILURE;
        }

        $this->resumen($indicadores, microtime(true) - $inicio);

        return self::SUCCESS;
    }

    private function resumen(Indicadores $indicadores, float $segundos): void
    {
        $this->newLine();
        $this->info(sprintf('Demo lista en %.1f s.', $segundos));
        $this->line(sprintf(
            'Superadmin: %d · Gerentes de proyecto: %d · Aprobadores: %d · Miembros: %d',
            Usuario::query()->where('rol', Rol::Superadmin->value)->count(),
            Usuario::query()->where('rol', Rol::Administrador->value)->count(),
            Membresia::query()->where('rol', RolProyecto::Aprobador->value)->count(),
            Membresia::query()->where('rol', RolProyecto::Miembro->value)->count(),
        ));

        $this->table(
            ['Proyecto', 'Fase', 'Salud'],
            Proyecto::query()->get()
                ->sortBy(fn (Proyecto $proyecto): int => $proyecto->fase_actual->posicion())
                ->map(fn (Proyecto $proyecto): array => [
                    $proyecto->nombre,
                    $proyecto->fase_actual->etiqueta(),
                    $indicadores->deProyecto($proyecto)['salud']?->etiqueta() ?? 'Archivado',
                ])
                ->values()
                ->all(),
        );

        $this->line('Usuarios de prueba y contraseña: README.md, sección «Datos de demostración».');
    }
}
