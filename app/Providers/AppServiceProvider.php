<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Services\Metricas;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Prometheus\CollectorRegistry;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Métricas de Prometheus (spec 011): una instancia por petición, compartida por el
        // middleware que registra y el controlador de /metrics.
        $this->app->singleton(Metricas::class, function (): Metricas {
            $tipo = (string) config('metricas.almacen');
            // En la consola APCu nunca está activo; el aviso solo importa en las peticiones web.
            if ($tipo === 'apcu' && ! Metricas::apcuDisponible() && ! $this->app->runningInConsole()) {
                Log::warning('metricas: APCu no está activo; los contadores solo duran cada petición.');
            }

            return new Metricas(
                new CollectorRegistry(Metricas::almacen($tipo), false),
                (string) config('metricas.espacio'),
                self::cubos('metricas.cubos_duracion'),
                self::cubos('metricas.cubos_memoria'),
            );
        });
    }

    /**
     * @return list<float>
     */
    private static function cubos(string $clave): array
    {
        $cubos = config($clave);

        return array_values(array_map(floatval(...), is_array($cubos) ? $cubos : []));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Entregables obligatorios de cada fase (spec 003, CU-05).
        Gate::define('configurar-fases', fn (Usuario $usuario): bool => $usuario->esSuperadmin());
        Gate::define('ver-cmi-portafolio', fn (Usuario $usuario): bool => $usuario->esSuperadmin());
    }
}
