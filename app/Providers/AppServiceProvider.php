<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
