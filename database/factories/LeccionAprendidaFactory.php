<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Lecciones aprendidas (spec 020): por defecto registradas hoy en el Cierre.
 *
 * @extends Factory<LeccionAprendida>
 */
class LeccionAprendidaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'usuario_id' => Usuario::factory(),
            'fase' => Fase::Cierre,
            'descripcion' => 'Conviene '.fake()->words(5, true),
            'fecha' => CarbonImmutable::now('UTC')->startOfDay(),
        ];
    }
}
