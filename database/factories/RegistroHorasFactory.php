<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Registros de horas (spec 020): 4 horas de hoy a 25 la hora, en una tarea del mismo proyecto.
 *
 * @extends Factory<RegistroHoras>
 */
class RegistroHorasFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'tarea_id' => fn (array $atributos): string => Tarea::factory()->create(['proyecto_id' => $atributos['proyecto_id']])->id,
            'usuario_id' => Usuario::factory(),
            'fecha' => CarbonImmutable::now('UTC')->startOfDay(),
            'horas' => 4.0,
            'costo' => 100.0,
        ];
    }
}
