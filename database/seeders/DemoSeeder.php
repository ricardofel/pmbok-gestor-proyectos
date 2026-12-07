<?php

declare(strict_types=1);

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Database\Seeders\Demo\ProyectosDemo;
use Database\Seeders\Demo\UsuariosDemo;
use Illuminate\Database\Seeder;

/**
 * Datos de la demo (spec 013, data-model.md): 19 usuarios y 5 proyectos, uno por fase.
 * Parte de una base vacía: lo ejecuta `php artisan demo:reiniciar`.
 */
final class DemoSeeder extends Seeder
{
    /**
     * Contraseña común y ficticia de todos los usuarios de la demo (research 5),
     * documentada en el README. Solo existe al sembrar la demo.
     */
    public const CONTRASENA = 'demo-pmbok-2026';

    public function run(UsuariosDemo $usuarios, ProyectosDemo $proyectos): void
    {
        $horaAnterior = CarbonImmutable::getTestNow();

        try {
            $proyectos->sembrar($usuarios->sembrar(self::CONTRASENA));
        } finally {
            CarbonImmutable::setTestNow($horaAnterior);
        }
    }
}
