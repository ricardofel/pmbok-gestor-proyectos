<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoTarea;
use App\Models\Proyecto;
use App\Models\Tarea;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tareas (spec 020): por defecto por hacer, sin avance ni responsable.
 *
 * @extends Factory<Tarea>
 */
class TareaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hoy = CarbonImmutable::now('UTC');

        return [
            'proyecto_id' => Proyecto::factory(),
            'titulo' => 'Tarea '.fake()->unique()->words(3, true),
            'estado' => EstadoTarea::PorHacer,
            'avance' => 0,
            'responsable_id' => null,
            'fecha_inicio' => $hoy->subDays(2),
            'fecha_fin' => $hoy->addDays(8),
        ];
    }

    public function estado(EstadoTarea $estado, int $avance): static
    {
        return $this->state(['estado' => $estado, 'avance' => $avance]);
    }
}
