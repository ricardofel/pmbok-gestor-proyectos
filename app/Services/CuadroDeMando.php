<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoEntregable;
use App\Enums\EstadoIncidente;
use App\Enums\EstadoProyecto;
use App\Enums\EstadoRiesgo;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\Semaforo;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;

/**
 * CMI completo reducido (spec 010): las cuatro perspectivas del Balanced Scorecard con los
 * datos que ya crean las fases (004, 007 y 009), el ranking de salud y el presupuesto del
 * portafolio. Se calcula al vuelo, como el CMI básico (spec 005).
 *
 * @phpstan-type Medida array{nombre: string, valor: string, semaforo: Semaforo|null}
 * @phpstan-type Perspectiva array{nombre: string, medidas: list<Medida>}
 */
final class CuadroDeMando
{
    public function __construct(
        private readonly Indicadores $indicadores,
        private readonly ValorGanado $valorGanado,
    ) {}

    /**
     * @return list<Perspectiva>
     */
    public function perspectivas(Proyecto $proyecto): array
    {
        /** @var CorteValorGanado|null $corte */
        $corte = $proyecto->cortesValorGanado()->orderByDesc('fecha_corte')->first();
        $entregables = $proyecto->entregables()->get();
        $cambios = $proyecto->solicitudesCambio()->get();
        $riesgosAltos = $proyecto->riesgos()->where('estado', EstadoRiesgo::Abierto->value)->get()
            ->filter(fn (Riesgo $riesgo): bool => $riesgo->esAlto())->count();

        return [
            ['nombre' => 'Financiera', 'medidas' => [
                $this->indice('Índice de desempeño del costo (CPI)', $corte?->cpi()),
                $this->medida('Variación a la conclusión (VAC)', $corte === null ? null : $this->dinero($corte->vac())),
                $this->medida('Estimación a la conclusión frente al presupuesto (EAC / BAC)', $corte === null ? null : $this->dinero($corte->eac()).' / '.$this->dinero($corte->bac)),
            ]],
            ['nombre' => 'Cliente e interesados', 'medidas' => [
                $this->medida('Entregables aceptados', $entregables->isEmpty() ? null : $entregables->where('estado', EstadoEntregable::Aceptado)->count().' de '.$entregables->count()),
                $this->medida('Incidentes abiertos', (string) $proyecto->incidentes()->where('estado', EstadoIncidente::Abierto->value)->count()),
                $this->medida('Interesados registrados', (string) count($proyecto->interesados ?? [])),
            ]],
            ['nombre' => 'Procesos internos', 'medidas' => [
                $this->indice('Índice de desempeño del cronograma (SPI)', $corte?->spi()),
                $this->medida('Cambios aprobados / rechazados', $cambios->where('estado', EstadoSolicitudCambio::Aprobada)->count().' / '.$cambios->where('estado', EstadoSolicitudCambio::Rechazada)->count()),
                ['nombre' => 'Riesgos altos abiertos', 'valor' => (string) $riesgosAltos, 'semaforo' => $riesgosAltos === 0 ? Semaforo::Verde : Semaforo::Rojo],
            ]],
            ['nombre' => 'Aprendizaje y crecimiento', 'medidas' => [
                $this->medida('Lecciones aprendidas', (string) $proyecto->lecciones()->count()),
                $this->medida('Personas en el equipo', (string) $proyecto->membresias()->count()),
            ]],
        ];
    }

    /**
     * Proyectos activos de peor a mejor salud (spec 010, CU-31).
     *
     * @return list<array{proyecto: Proyecto, salud: Semaforo|null, motivo: string|null}>
     */
    public function ranking(): array
    {
        $filas = Proyecto::query()->where('estado', '!=', EstadoProyecto::Archivado->value)->orderBy('nombre')->get()
            ->map(function (Proyecto $proyecto): array {
                $cmi = $this->indicadores->deProyecto($proyecto);

                return ['proyecto' => $proyecto, 'salud' => $cmi['salud'], 'motivo' => $cmi['motivo']];
            })->values()->all();

        usort($filas, fn (array $a, array $b): int => ($b['salud']?->gravedad() ?? 0) <=> ($a['salud']?->gravedad() ?? 0));

        return $filas;
    }

    /**
     * Presupuesto aprobado (líneas base de costo vigentes) frente al costo real registrado.
     *
     * @return array{total: float, ejecutado: float}
     */
    public function presupuesto(): array
    {
        $total = 0.0;

        foreach (Proyecto::query()->pluck('id') as $id) {
            $total += LineaBase::vigenteDe((string) $id, TipoLineaBase::Costo)?->montoTotal() ?? 0.0;
        }

        return ['total' => $total, 'ejecutado' => (float) RegistroHoras::query()->sum('costo')];
    }

    /**
     * @return Medida
     */
    private function indice(string $nombre, ?float $valor): array
    {
        return [
            'nombre' => $nombre,
            'valor' => $valor === null ? 'Sin datos todavía' : number_format($valor, 2),
            'semaforo' => $this->valorGanado->semaforo($valor),
        ];
    }

    /**
     * @return Medida
     */
    private function medida(string $nombre, ?string $valor): array
    {
        return ['nombre' => $nombre, 'valor' => $valor ?? 'Sin datos todavía', 'semaforo' => null];
    }

    private function dinero(?float $valor): string
    {
        return $valor === null ? '—' : '$'.number_format($valor, 2);
    }
}
