<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * La base de datos de desarrollo arranca vacía: los datos de demostración
     * los carga `php artisan demo:reiniciar` (spec 013), que borra la base antes de sembrar
     * DemoSeeder. Aquí no se llama a DemoSeeder: sobre una base con datos duplicaría usuarios.
     */
    public function run(): void
    {
        //
    }
}
