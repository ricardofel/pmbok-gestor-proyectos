<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EnfoqueDesarrollo;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Nivel;
use App\Enums\ResponsabilidadRaci;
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
     * Con el acta de constitución embebida (spec 020), aprobada por un Aprobador o sin aprobar.
     */
    public function conActa(bool $aprobada = true): static
    {
        return $this->state(function () use ($aprobada): array {
            $hoy = CarbonImmutable::today();

            return ['acta' => [
                'objetivo' => 'Digitalizar la gestión de pedidos.',
                'justificacion' => 'Los pedidos en papel se pierden.',
                'alcance_alto_nivel' => 'Registro, seguimiento e informes de pedidos.',
                'presupuesto_preliminar' => 10000.0,
                'fecha_inicio' => $hoy->toDateString(),
                'fecha_fin' => $hoy->addMonths(4)->toDateString(),
                'supuestos' => 'El cliente dedica 2 horas por semana.',
                'restricciones' => 'Entrega antes de fin de semestre.',
                'aprobada' => $aprobada,
                'aprobacion' => $aprobada ? [
                    'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
                    'usuario_id' => Usuario::factory()->create()->id,
                    'comentario' => 'Aprobada por el sponsor.',
                ] : null,
            ]];
        });
    }

    /**
     * Con interesados embebidos (spec 020); el primero es el sponsor (research R4).
     */
    public function conInteresados(int $cantidad = 3): static
    {
        return $this->state(fn (): array => ['interesados' => array_map(fn (int $posicion): array => [
            'id' => (string) Str::uuid(),
            'nombre' => fake()->name(),
            'rol' => $posicion === 0 ? 'Sponsor' : 'Usuario clave',
            'poder' => ($posicion === 0 ? Nivel::Alto : Nivel::Bajo)->value,
            'interes' => Nivel::Alto->value,
            'estrategia' => $posicion === 0 ? 'Gestionar de cerca' : 'Mantener informado',
        ], range(0, $cantidad - 1))]);
    }

    /**
     * Con el plan del proyecto embebido (spec 020): enfoque, comunicación, criterios y RACI.
     */
    public function conPlan(): static
    {
        return $this->state(['plan' => [
            'enfoque' => EnfoqueDesarrollo::Hibrido->value,
            'plan_comunicaciones' => 'Reunión semanal con el sponsor e informe mensual.',
            'criterios_calidad' => ['Cero errores críticos en la entrega', 'Tiempo de respuesta menor de 2 segundos'],
            'raci' => [
                ['actividad' => 'Análisis', 'persona' => 'Gerente', 'responsabilidad' => ResponsabilidadRaci::Aprobador->value],
                ['actividad' => 'Análisis', 'persona' => 'Analista', 'responsabilidad' => ResponsabilidadRaci::Responsable->value],
                ['actividad' => 'Pruebas', 'persona' => 'Sponsor', 'responsabilidad' => ResponsabilidadRaci::Informado->value],
            ],
        ]]);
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
