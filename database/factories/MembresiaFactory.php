<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RolProyecto;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membresia>
 */
class MembresiaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'usuario_id' => Usuario::factory(),
            'rol' => RolProyecto::Miembro,
            'desde' => now(),
        ];
    }

    public function aprobador(): static
    {
        return $this->state(['rol' => RolProyecto::Aprobador]);
    }

    public function miembro(): static
    {
        return $this->state(['rol' => RolProyecto::Miembro]);
    }
}
