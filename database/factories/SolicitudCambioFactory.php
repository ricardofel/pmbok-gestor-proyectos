<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoSolicitudCambio;
use App\Enums\TipoLineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solicitudes de cambio (spec 020): por defecto propuestas sobre la línea base de costo.
 *
 * @extends Factory<SolicitudCambio>
 */
class SolicitudCambioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'solicitante_id' => Usuario::factory(),
            'descripcion' => 'Ampliar el presupuesto de '.fake()->words(2, true),
            'justificacion' => 'El cliente pidió un módulo más.',
            'analisis_impacto' => 'Más costo y dos semanas más de plazo.',
            'tipo_linea_base' => TipoLineaBase::Costo,
            'snapshot_propuesto' => ['partidas' => [
                ['concepto' => 'Partida 1', 'monto' => 6000.0],
                ['concepto' => 'Partida 2', 'monto' => 5000.0],
            ]],
            'estado' => EstadoSolicitudCambio::Propuesta,
            'fecha' => CarbonImmutable::now('UTC'),
            'resuelta_por' => null,
            'fecha_resolucion' => null,
            'motivo_rechazo' => null,
            'linea_base_id' => null,
        ];
    }

    public function aprobada(): static
    {
        return $this->state([
            'estado' => EstadoSolicitudCambio::Aprobada,
            'resuelta_por' => Usuario::factory(),
            'fecha_resolucion' => CarbonImmutable::now('UTC'),
        ]);
    }

    public function rechazada(): static
    {
        return $this->state([
            'estado' => EstadoSolicitudCambio::Rechazada,
            'resuelta_por' => Usuario::factory(),
            'fecha_resolucion' => CarbonImmutable::now('UTC'),
            'motivo_rechazo' => 'No hay presupuesto para ampliar el alcance.',
        ]);
    }
}
