<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoEntregable;
use App\Models\Entregable;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Entregables (spec 020): por defecto pendientes y sin evidencias.
 *
 * @extends Factory<Entregable>
 */
class EntregableFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'nombre' => 'Entregable '.fake()->unique()->words(2, true),
            'estado' => EstadoEntregable::Pendiente,
            'evidencias' => [],
        ];
    }

    /**
     * Con la evidencia de conformidad que corresponde: aceptada, o rechazada con motivo.
     */
    public function estado(EstadoEntregable $estado): static
    {
        return $this->state(fn (): array => [
            'estado' => $estado,
            'evidencias' => match ($estado) {
                EstadoEntregable::Aceptado => [self::evidencia(true, null)],
                EstadoEntregable::Rechazado => [self::evidencia(false, 'No cumple los criterios de aceptación.')],
                default => [],
            },
        ]);
    }

    /**
     * @return array{fecha: string, usuario_id: string, aceptado: bool, comentario: string, motivo: string|null, adjunto: null}
     */
    private static function evidencia(bool $aceptado, ?string $motivo): array
    {
        return [
            'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
            'usuario_id' => Usuario::factory()->create()->id,
            'aceptado' => $aceptado,
            'comentario' => $aceptado ? 'Conforme.' : 'No conforme.',
            'motivo' => $motivo,
            'adjunto' => null,
        ];
    }
}
