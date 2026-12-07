<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\Semaforo;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Valor ganado frente a las líneas base (spec 007, CU-24; research R2 y R3).
 *
 * @phpstan-import-type Snapshot from LineaBase
 */
final class ValorGanado
{
    public function __construct(
        private readonly FaseDeTrabajo $fase,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * BAC de la línea base de costo vigente; PV del cronograma vigente; EV del avance de
     * las tareas; AC de los costos registrados hasta el día dado (FR-006).
     *
     * @return array{bac: float, pv: float, ev: float, ac: float}
     *
     * @throws ValidationException si falta la línea base de costo o la de cronograma
     */
    public function calcular(Proyecto $proyecto, CarbonImmutable $dia): array
    {
        $costo = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo);
        $cronograma = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Cronograma);

        if ($costo === null || $cronograma === null) {
            throw ValidationException::withMessages([
                FaseDeTrabajo::ERROR => 'Para medir el valor ganado hacen falta las líneas base de costo y de cronograma aprobadas.',
            ]);
        }

        $bac = $costo->montoTotal();
        $avanceMedio = (float) ($proyecto->tareas()->avg('avance') ?? 0);

        return [
            'bac' => $bac,
            'pv' => $bac * $this->avancePlanificado($cronograma->snapshot, $dia),
            'ev' => $bac * $avanceMedio / 100,
            'ac' => (float) $proyecto->registrosHoras()->where('fecha', '<=', $dia)->sum('costo'),
        ];
    }

    /**
     * Toma el corte de hoy, o actualiza el de hoy si ya existe (FR-006, research R2).
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si la fase no lo admite o falta una línea base
     */
    public function tomarCorte(Usuario $gerente, Proyecto $proyecto): CorteValorGanado
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->fase->asegurar($proyecto);

        $hoy = CarbonImmutable::today();
        $valores = $this->calcular($proyecto, $hoy);
        $corte = $proyecto->cortesValorGanado()->where('fecha_corte', $hoy)->first();
        $antes = $corte?->only(['bac', 'pv', 'ev', 'ac']);

        if ($corte === null) {
            $corte = $proyecto->cortesValorGanado()->create(['fecha_corte' => $hoy->toDateString(), ...$valores]);
        } else {
            $corte->update($valores);
        }

        $this->auditoria->registrar(AccionAuditoria::CorteValorGanado, 'corte_evm', $corte->id, $antes, [
            'fecha_corte' => $hoy->toDateString(),
            ...$valores,
        ], $gerente);

        $this->fase->completar($gerente, $proyecto, 'corte-de-valor-ganado');

        return $corte;
    }

    /**
     * Cortes del más reciente al más antiguo.
     *
     * @return Collection<int, CorteValorGanado>
     */
    public function historial(Proyecto $proyecto): Collection
    {
        return $proyecto->cortesValorGanado()->orderByDesc('fecha_corte')->get();
    }

    /**
     * Color de un CPI o un SPI: por debajo del umbral cambia (FR-007, research R3).
     */
    public function semaforo(?float $indice): ?Semaforo
    {
        if ($indice === null) {
            return null;
        }

        return match (true) {
            $indice < $this->umbral('rojo') => Semaforo::Rojo,
            $indice < $this->umbral('amarillo') => Semaforo::Amarillo,
            default => Semaforo::Verde,
        };
    }

    /**
     * Fracción del trabajo planificado que debería estar hecho al final del día dado: días
     * transcurridos entre días totales de las actividades que no son hitos.
     *
     * @param  Snapshot  $snapshot
     */
    private function avancePlanificado(array $snapshot, CarbonImmutable $dia): float
    {
        $total = 0;
        $transcurrido = 0;

        foreach ($snapshot['actividades'] ?? [] as $actividad) {
            if ($actividad['es_hito']) {
                continue;
            }

            $inicio = CarbonImmutable::parse($actividad['inicio'])->startOfDay();
            $duracion = (int) $inicio->diffInDays(CarbonImmutable::parse($actividad['fin'])->startOfDay()) + 1;
            $total += $duracion;
            $transcurrido += max(0, min($duracion, (int) $inicio->diffInDays($dia->startOfDay()) + 1));
        }

        return $total === 0 ? 0.0 : $transcurrido / $total;
    }

    private function umbral(string $color): float
    {
        $valor = config("indicadores.indices_de_desempeno.{$color}");

        if (! is_float($valor) && ! is_int($valor)) {
            throw new LogicException("Falta el umbral «indices_de_desempeno.{$color}» en config/indicadores.php.");
        }

        return (float) $valor;
    }
}
