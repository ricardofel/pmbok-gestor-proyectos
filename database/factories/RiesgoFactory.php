<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoRiesgo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Riesgos (spec 020): por defecto abiertos, con probabilidad e impacto de 1 a 5.
 *
 * @extends Factory<Riesgo>
 */
class RiesgoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'descripcion' => 'Riesgo de '.fake()->words(3, true),
            'probabilidad' => fake()->numberBetween(1, 5),
            'impacto' => fake()->numberBetween(1, 5),
            'respuesta' => 'Mitigar con una revisión semanal.',
            'responsable' => fake()->name(),
            'estado' => EstadoRiesgo::Abierto,
            'disparadores' => null,
        ];
    }

    public function conSeveridad(int $probabilidad, int $impacto): static
    {
        return $this->state(['probabilidad' => $probabilidad, 'impacto' => $impacto]);
    }

    public function cerrado(): static
    {
        return $this->state(['estado' => EstadoRiesgo::Cerrado]);
    }
}
