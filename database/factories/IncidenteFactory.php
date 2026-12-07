<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoIncidente;
use App\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Incidentes (spec 020): por defecto abiertos y de prioridad media.
 *
 * @extends Factory<Incidente>
 */
class IncidenteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'descripcion' => 'El cliente no puede '.fake()->words(3, true),
            'prioridad' => PrioridadIncidente::Media,
            'responsable' => fake()->name(),
            'estado' => EstadoIncidente::Abierto,
            'resolucion' => null,
            'fecha_resolucion' => null,
        ];
    }

    public function resuelto(): static
    {
        return $this->state([
            'estado' => EstadoIncidente::Resuelto,
            'resolucion' => 'Se corrigió y el cliente lo confirmó.',
            'fecha_resolucion' => CarbonImmutable::now('UTC'),
        ]);
    }
}
