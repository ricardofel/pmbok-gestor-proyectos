<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CorteValorGanado;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cortes de valor ganado (spec 020): por defecto de hoy, algo retrasado y por encima del costo.
 *
 * @extends Factory<CorteValorGanado>
 */
class CorteValorGanadoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'fecha_corte' => CarbonImmutable::now('UTC')->startOfDay(),
            'bac' => 10000.0,
            'pv' => 5000.0,
            'ev' => 4500.0,
            'ac' => 4800.0,
        ];
    }
}
