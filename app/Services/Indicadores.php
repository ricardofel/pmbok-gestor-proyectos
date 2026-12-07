<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Semaforo;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use LogicException;

/**
 * Indicadores del CMI básico (spec 005, CU-30 y CU-31): se calculan al vuelo a partir
 * de los proyectos, sin guardarlos (research R1). Los umbrales salen de
 * config/indicadores.php (research R2).
 *
 * @phpstan-type Indicador array{clave: string, nombre: string, valor: int, amarillo: int, rojo: int, semaforo: Semaforo}
 * @phpstan-type CmiDeProyecto array{proyecto: Proyecto, gerente: string|null, dias_en_fase: int, dias_esperando: int|null, completos: list<string>, pendientes: list<string>, porcentaje: int, indicadores: list<Indicador>, salud: Semaforo|null, motivo: string|null}
 * @phpstan-type CmiDePortafolio array{
 *     totales: array{proyectos: int, en_curso: int, pendiente_aprobacion: int, archivados: int},
 *     por_fase: list<array{fase: Fase, proyectos: int}>,
 *     por_gerente: list<array{gerente: string, proyectos: int, en_alerta: int}>,
 *     por_salud: list<array{semaforo: Semaforo, proyectos: int}>,
 *     alertas: list<CmiDeProyecto>
 * }
 */
final class Indicadores
{
    public function semaforo(int $valor, int $amarillo, int $rojo): Semaforo
    {
        return match (true) {
            $valor >= $rojo => Semaforo::Rojo,
            $valor >= $amarillo => Semaforo::Amarillo,
            default => Semaforo::Verde,
        };
    }

    /**
     * @return CmiDeProyecto
     */
    public function deProyecto(Proyecto $proyecto): array
    {
        return $this->calcular($proyecto, $proyecto->gerente?->nombre);
    }

    /**
     * @return CmiDePortafolio
     */
    public function dePortafolio(): array
    {
        $proyectos = Proyecto::query()->orderBy('nombre')->get();
        $nombres = Usuario::query()
            ->whereIn('id', $proyectos->pluck('gerente_id')->unique()->values()->all())
            ->pluck('nombre', 'id')
            ->all();
        $cmis = $proyectos->map(fn (Proyecto $proyecto): array => $this->calcular($proyecto, $nombres[$proyecto->gerente_id] ?? null))->all();

        return [
            'totales' => $this->totales($proyectos->all()),
            'por_fase' => $this->porFase($proyectos->all()),
            'por_gerente' => $this->porGerente($cmis),
            'por_salud' => array_map(fn (Semaforo $semaforo): array => [
                'semaforo' => $semaforo,
                'proyectos' => count(array_filter($cmis, fn (array $cmi): bool => $cmi['salud'] === $semaforo)),
            ], Semaforo::cases()),
            'alertas' => $this->alertas($cmis),
        ];
    }

    /**
     * @return CmiDeProyecto
     */
    private function calcular(Proyecto $proyecto, ?string $gerente): array
    {
        $fase = $proyecto->faseEnCurso();
        $entregables = $fase['entregables'];
        $completos = array_column(array_filter($entregables, fn (array $entregable): bool => $entregable['completado']), 'nombre');
        $pendientes = array_column(array_filter($entregables, fn (array $entregable): bool => ! $entregable['completado']), 'nombre');
        $diasEnFase = $this->diasDesde($fase['fecha_inicio']);
        $diasEsperando = $proyecto->estado === EstadoProyecto::PendienteAprobacion
            ? $this->diasDesde($fase['propuesta']['fecha'] ?? null)
            : null;
        $indicadores = $proyecto->estaArchivado() ? [] : $this->indicadores($diasEnFase, $diasEsperando);
        $peor = $this->peor($indicadores);

        return [
            'proyecto' => $proyecto,
            'gerente' => $gerente,
            'dias_en_fase' => $diasEnFase,
            'dias_esperando' => $diasEsperando,
            'completos' => $completos,
            'pendientes' => $pendientes,
            'porcentaje' => $entregables === [] ? 0 : intdiv(100 * count($completos), count($entregables)),
            'indicadores' => $indicadores,
            'salud' => $peor['semaforo'] ?? null,
            'motivo' => $peor !== null && $peor['semaforo']->esAlerta() ? $this->motivo($proyecto, $peor) : null,
        ];
    }

    /**
     * @return list<Indicador>
     */
    private function indicadores(int $diasEnFase, ?int $diasEsperando): array
    {
        $indicadores = [$this->indicador('dias_en_fase', 'Días en la fase', $diasEnFase)];

        if ($diasEsperando !== null) {
            $indicadores[] = $this->indicador('dias_esperando_aprobacion', 'Días esperando aprobación', $diasEsperando);
        }

        return $indicadores;
    }

    /**
     * @return Indicador
     */
    private function indicador(string $clave, string $nombre, int $valor): array
    {
        $amarillo = $this->umbral("indicadores.{$clave}.amarillo");
        $rojo = $this->umbral("indicadores.{$clave}.rojo");

        return [
            'clave' => $clave,
            'nombre' => $nombre,
            'valor' => $valor,
            'amarillo' => $amarillo,
            'rojo' => $rojo,
            'semaforo' => $this->semaforo($valor, $amarillo, $rojo),
        ];
    }

    /**
     * Un umbral que falte daría 0 y pondría todo en rojo: mejor fallar claro (spec 010).
     *
     * @throws LogicException si el umbral no está configurado como número entero
     */
    private function umbral(string $clave): int
    {
        $valor = config($clave);

        if (! is_int($valor)) {
            throw new LogicException("Falta el umbral «{$clave}» en config/indicadores.php.");
        }

        return $valor;
    }

    /**
     * El indicador de peor semáforo; con empate, el primero (research R3).
     *
     * @param  list<Indicador>  $indicadores
     * @return Indicador|null
     */
    private function peor(array $indicadores): ?array
    {
        $peor = null;

        foreach ($indicadores as $indicador) {
            if ($peor === null || $indicador['semaforo']->gravedad() > $peor['semaforo']->gravedad()) {
                $peor = $indicador;
            }
        }

        return $peor;
    }

    /**
     * @param  Indicador  $indicador
     */
    private function motivo(Proyecto $proyecto, array $indicador): string
    {
        $dias = $indicador['valor'] === 1 ? '1 día' : "{$indicador['valor']} días";
        $umbral = $indicador['semaforo'] === Semaforo::Rojo
            ? "rojo desde {$indicador['rojo']}"
            : "amarillo desde {$indicador['amarillo']}";

        return $indicador['clave'] === 'dias_esperando_aprobacion'
            ? "Espera la decisión del Aprobador desde hace {$dias} ({$umbral})."
            : "Lleva {$dias} en {$proyecto->fase_actual->etiqueta()} ({$umbral}).";
    }

    /**
     * Días naturales completos desde una fecha ISO 8601 (research R4); sin fecha, 0.
     */
    private function diasDesde(?string $fecha): int
    {
        if ($fecha === null) {
            return 0;
        }

        return max(0, (int) floor(CarbonImmutable::parse($fecha)->diffInDays(CarbonImmutable::now('UTC'))));
    }

    /**
     * @param  list<Proyecto>  $proyectos
     * @return array{proyectos: int, en_curso: int, pendiente_aprobacion: int, archivados: int}
     */
    private function totales(array $proyectos): array
    {
        $contar = fn (EstadoProyecto $estado): int => count(array_filter($proyectos, fn (Proyecto $proyecto): bool => $proyecto->estado === $estado));

        return [
            'proyectos' => count($proyectos),
            'en_curso' => $contar(EstadoProyecto::EnCurso),
            'pendiente_aprobacion' => $contar(EstadoProyecto::PendienteAprobacion),
            'archivados' => $contar(EstadoProyecto::Archivado),
        ];
    }

    /**
     * Proyectos no archivados en cada fase, en el orden del ciclo de vida.
     *
     * @param  list<Proyecto>  $proyectos
     * @return list<array{fase: Fase, proyectos: int}>
     */
    private function porFase(array $proyectos): array
    {
        return array_map(fn (Fase $fase): array => [
            'fase' => $fase,
            'proyectos' => count(array_filter(
                $proyectos,
                fn (Proyecto $proyecto): bool => ! $proyecto->estaArchivado() && $proyecto->fase_actual === $fase,
            )),
        ], Fase::cases());
    }

    /**
     * @param  list<CmiDeProyecto>  $cmis
     * @return list<array{gerente: string, proyectos: int, en_alerta: int}>
     */
    private function porGerente(array $cmis): array
    {
        $filas = [];

        foreach ($cmis as $cmi) {
            $id = $cmi['proyecto']->gerente_id;
            $filas[$id] ??= ['gerente' => $cmi['gerente'] ?? 'Sin asignar', 'proyectos' => 0, 'en_alerta' => 0];
            $filas[$id]['proyectos']++;
            $filas[$id]['en_alerta'] += $cmi['salud']?->esAlerta() === true ? 1 : 0;
        }

        $filas = array_values($filas);
        usort($filas, fn (array $a, array $b): int => strcmp($this->paraOrdenar($a['gerente']), $this->paraOrdenar($b['gerente'])));

        return $filas;
    }

    /**
     * Clave de orden alfabético sin tildes ni mayúsculas («Álvaro» antes que «Beatriz»).
     */
    private function paraOrdenar(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }

    /**
     * Proyectos con salud amarilla o roja: los rojos primero y, dentro de cada color,
     * los que llevan más días en la fase.
     *
     * @param  list<CmiDeProyecto>  $cmis
     * @return list<CmiDeProyecto>
     */
    private function alertas(array $cmis): array
    {
        $alertas = array_values(array_filter($cmis, fn (array $cmi): bool => $cmi['salud']?->esAlerta() === true));

        usort($alertas, fn (array $a, array $b): int => [$b['salud']->gravedad(), $b['dias_en_fase']]
            <=> [$a['salud']->gravedad(), $a['dias_en_fase']]);

        return $alertas;
    }
}
