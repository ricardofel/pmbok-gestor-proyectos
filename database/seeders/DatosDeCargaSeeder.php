<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Usuario;
use App\Services\GestionDeUsuarios;
use App\Services\Portafolio;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de la prueba de carga (spec 011, data-model «Datos de la carga»; research R7).
 *
 * Crea, con los Services de la aplicación, el Superadmin con el que entra k6, un gerente y
 * cinco proyectos. Es idempotente y solo corre en los entornos de config('metricas.carga.entornos'):
 * su contraseña es conocida y no debe existir en ningún otro sitio.
 *
 * php artisan db:seed --class=DatosDeCargaSeeder --force
 */
final class DatosDeCargaSeeder extends Seeder
{
    public const PROYECTOS = 5;

    public const CORREO_GERENTE = 'gerente.carga@pmbok.test';

    public function run(GestionDeUsuarios $usuarios, Portafolio $portafolio): void
    {
        $this->comprobarEntorno();

        $correo = (string) config('metricas.carga.correo');
        if (Usuario::query()->where('correo', Usuario::normalizarCorreo($correo))->exists()) {
            $this->command?->info('Los datos de la carga ya existen.');

            return;
        }

        $carga = $usuarios->crearSuperadmin('Usuario de la carga', $correo, (string) config('metricas.carga.clave'));
        $gerente = $usuarios->darDeAlta($carga, 'Gerente de la carga', self::CORREO_GERENTE, Rol::Administrador);

        foreach (range(1, self::PROYECTOS) as $numero) {
            $portafolio->registrar($carga, "Proyecto de carga {$numero}", $gerente);
        }

        $this->command?->info('Datos de la carga creados: 1 Superadmin, 1 gerente y '.self::PROYECTOS.' proyectos.');
    }

    private function comprobarEntorno(): void
    {
        $permitidos = config('metricas.carga.entornos');
        $permitidos = is_array($permitidos) ? array_values(array_filter($permitidos, is_string(...))) : [];

        if (! app()->environment($permitidos)) {
            throw new RuntimeException('DatosDeCargaSeeder solo se ejecuta en: '.implode(', ', $permitidos).'.');
        }
    }
}
