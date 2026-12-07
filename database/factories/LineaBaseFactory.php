<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Líneas base (spec 020): por defecto la versión siguiente a las que ya tenga el proyecto de
 * ese tipo (la 1 si no hay ninguna), propuesta y sin aprobar. La numeración solo funciona
 * creando de una en una: con ->count() todas se calculan antes de guardar ninguna, así que
 * hay que fijar las versiones con ->version() o ->sequence().
 *
 * @extends Factory<LineaBase>
 */
class LineaBaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'tipo' => TipoLineaBase::Alcance,
            // La siguiente a las que ya tenga el proyecto de ese tipo (1 si no hay ninguna).
            'version' => fn (array $atributos): int => 1 + (int) LineaBase::query()
                ->where('proyecto_id', $atributos['proyecto_id'])
                ->where('tipo', $atributos['tipo'] instanceof TipoLineaBase ? $atributos['tipo']->value : $atributos['tipo'])
                ->max('version'),
            'vigente' => false,
            'fecha_aprobacion' => null,
            'solicitud_cambio_id' => null,
            'snapshot' => self::snapshotDeAlcance(),
        ];
    }

    public function alcance(): static
    {
        return $this->state(['tipo' => TipoLineaBase::Alcance, 'snapshot' => self::snapshotDeAlcance()]);
    }

    /**
     * Tres actividades alrededor de hoy: una terminada, un hito hoy y una en marcha.
     */
    public function cronograma(): static
    {
        $hoy = CarbonImmutable::today();

        return $this->state(['tipo' => TipoLineaBase::Cronograma, 'snapshot' => ['actividades' => [
            ['nombre' => 'Análisis', 'inicio' => $hoy->subDays(20)->toDateString(), 'fin' => $hoy->subDays(5)->toDateString(), 'es_hito' => false],
            ['nombre' => 'Entrega del prototipo', 'inicio' => $hoy->toDateString(), 'fin' => $hoy->toDateString(), 'es_hito' => true],
            ['nombre' => 'Construcción', 'inicio' => $hoy->subDays(5)->toDateString(), 'fin' => $hoy->addDays(25)->toDateString(), 'es_hito' => false],
        ]]]);
    }

    /**
     * @param  list<float>  $montos  una partida por importe
     */
    public function costo(array $montos = [6000.0, 4000.0]): static
    {
        $partidas = [];

        foreach ($montos as $posicion => $monto) {
            $partidas[] = ['concepto' => 'Partida '.($posicion + 1), 'monto' => $monto];
        }

        return $this->state(['tipo' => TipoLineaBase::Costo, 'snapshot' => ['partidas' => $partidas]]);
    }

    public function aprobada(): static
    {
        return $this->state(['vigente' => true, 'fecha_aprobacion' => CarbonImmutable::now('UTC')]);
    }

    /**
     * Una versión ya aprobada, vigente o sustituida por otra posterior.
     */
    public function version(int $version, bool $vigente): static
    {
        return $this->state(['version' => $version, 'vigente' => $vigente, 'fecha_aprobacion' => CarbonImmutable::now('UTC')]);
    }

    /**
     * @return array{elementos: list<array{nombre: string, tipo: string, prioridad: int}>}
     */
    private static function snapshotDeAlcance(): array
    {
        return ['elementos' => [
            ['nombre' => 'Módulo de usuarios', 'tipo' => 'paquete de trabajo', 'prioridad' => 1],
            ['nombre' => 'Informes', 'tipo' => 'paquete de trabajo', 'prioridad' => 2],
        ]];
    }
}
