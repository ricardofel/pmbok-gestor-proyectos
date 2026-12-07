<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Proyectos con sus 5 fases (spec 003): por defecto en Inicio, en curso y sin
 * entregables obligatorios.
 *
 * @extends Factory<Proyecto>
 */
class ProyectoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Proyecto '.fake()->unique()->words(2, true),
            'gerente_id' => Usuario::factory()->gerente(),
            'fase_actual' => Fase::Inicio,
            'estado' => EstadoProyecto::EnCurso,
            'fases' => self::fases(Fase::Inicio, []),
        ];
    }

    /**
     * En la fase indicada, con las anteriores completadas y estos entregables en la actual.
     *
     * @param  array<string, bool>  $entregables  nombre => completado
     */
    public function enFase(Fase $fase, array $entregables = []): static
    {
        return $this->state([
            'fase_actual' => $fase,
            'fases' => self::fases($fase, $entregables),
        ]);
    }

    /**
     * En la fase actual (Inicio si no se indicó otra), con estos entregables.
     *
     * @param  array<string, bool>  $entregables  nombre => completado
     */
    public function conEntregables(array $entregables): static
    {
        return $this->state(fn (array $atributos): array => [
            'fases' => self::fases($atributos['fase_actual'], $entregables),
        ]);
    }

    public function archivado(): static
    {
        return $this->state(['estado' => EstadoProyecto::Archivado]);
    }

    /**
     * La estructura que guarda el servicio de fases: las anteriores completadas, la
     * actual empezada hace 3 días y las siguientes sin empezar.
     *
     * @param  array<string, bool>  $entregables  nombre => completado
     * @return list<array<string, mixed>>
     */
    public static function fases(Fase $actual, array $entregables): array
    {
        return array_map(fn (Fase $fase): array => [
            'fase' => $fase->value,
            'fecha_inicio' => $fase->posicion() <= $actual->posicion()
                ? CarbonImmutable::now('UTC')->subDays(3 + $actual->posicion() - $fase->posicion())->toIso8601String()
                : null,
            'completada' => $fase->posicion() < $actual->posicion(),
            'entregables' => $fase === $actual ? self::entregables($entregables) : [],
            'propuesta' => null,
            'aprobaciones' => [],
        ], Fase::cases());
    }

    /**
     * @param  array<string, bool>  $entregables
     * @return list<array{clave: string, nombre: string, dominios: list<string>, completado: bool}>
     */
    private static function entregables(array $entregables): array
    {
        $lista = [];

        foreach ($entregables as $nombre => $completado) {
            $lista[] = ['clave' => Str::slug($nombre), 'nombre' => $nombre, 'dominios' => ['planificacion'], 'completado' => $completado];
        }

        return $lista;
    }
}
