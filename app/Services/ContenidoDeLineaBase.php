<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

/**
 * El contenido de una línea base escrito como texto: una fila por línea y los campos
 * separados por punto y coma (spec 007, research R4). Convierte en los dos sentidos.
 *
 * @phpstan-import-type Snapshot from LineaBase
 */
final class ContenidoDeLineaBase
{
    private const SEPARADOR = ';';

    private const SI = ['sí', 'si'];

    private const NO = ['no'];

    public function formato(TipoLineaBase $tipo): string
    {
        return match ($tipo) {
            TipoLineaBase::Alcance => 'nombre; tipo; prioridad',
            TipoLineaBase::Cronograma => 'nombre; inicio (AAAA-MM-DD); fin (AAAA-MM-DD); hito (sí o no)',
            TipoLineaBase::Costo => 'concepto; monto',
        };
    }

    /**
     * @param  Snapshot  $snapshot
     */
    public function aTexto(TipoLineaBase $tipo, array $snapshot): string
    {
        $lineas = match ($tipo) {
            TipoLineaBase::Alcance => array_map(
                fn (array $elemento): string => "{$elemento['nombre']}; {$elemento['tipo']}; {$elemento['prioridad']}",
                $snapshot['elementos'] ?? [],
            ),
            TipoLineaBase::Cronograma => array_map(
                fn (array $actividad): string => "{$actividad['nombre']}; {$actividad['inicio']}; {$actividad['fin']}; ".($actividad['es_hito'] ? 'sí' : 'no'),
                $snapshot['actividades'] ?? [],
            ),
            TipoLineaBase::Costo => array_map(
                fn (array $partida): string => "{$partida['concepto']}; ".number_format($partida['monto'], 2, '.', ''),
                $snapshot['partidas'] ?? [],
            ),
        };

        return implode("\n", $lineas);
    }

    /**
     * @return Snapshot
     *
     * @throws ValidationException en `contenido`, con la línea que falla
     */
    public function desdeTexto(TipoLineaBase $tipo, string $texto): array
    {
        $lineas = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $texto) ?: []),
            fn (string $linea): bool => $linea !== '',
        ));

        if ($lineas === []) {
            throw ValidationException::withMessages(['contenido' => 'Escribe al menos una línea.']);
        }

        $numeros = range(1, count($lineas));
        $campos = fn (int $numero): array => $this->campos($tipo, $numero, $lineas[$numero - 1]);

        return match ($tipo) {
            TipoLineaBase::Alcance => ['elementos' => array_map(fn (int $numero): array => $this->elemento($numero, $campos($numero)), $numeros)],
            TipoLineaBase::Cronograma => ['actividades' => array_map(fn (int $numero): array => $this->actividad($numero, $campos($numero)), $numeros)],
            TipoLineaBase::Costo => ['partidas' => array_map(fn (int $numero): array => $this->partida($numero, $campos($numero)), $numeros)],
        };
    }

    /**
     * Los campos de una línea, con tantos como pide el formato del tipo y ninguno vacío.
     *
     * @return list<string>
     */
    private function campos(TipoLineaBase $tipo, int $numero, string $linea): array
    {
        $campos = array_map('trim', explode(self::SEPARADOR, $linea));
        $esperados = count(explode(self::SEPARADOR, $this->formato($tipo)));

        if (count($campos) !== $esperados) {
            $this->error($numero, "debe tener {$esperados} campos separados por punto y coma ({$this->formato($tipo)})");
        }

        if (in_array('', $campos, true)) {
            $this->error($numero, 'ningún campo puede quedar vacío');
        }

        return $campos;
    }

    /**
     * @param  list<string>  $campos
     * @return array{nombre: string, tipo: string, prioridad: int}
     */
    private function elemento(int $numero, array $campos): array
    {
        if (! ctype_digit($campos[2]) || (int) $campos[2] < 1) {
            $this->error($numero, 'la prioridad debe ser un número entero mayor que 0');
        }

        return ['nombre' => $campos[0], 'tipo' => $campos[1], 'prioridad' => (int) $campos[2]];
    }

    /**
     * @param  list<string>  $campos
     * @return array{nombre: string, inicio: string, fin: string, es_hito: bool}
     */
    private function actividad(int $numero, array $campos): array
    {
        if (! $this->esFecha($campos[1]) || ! $this->esFecha($campos[2])) {
            $this->error($numero, 'las fechas van como AAAA-MM-DD');
        }

        if ($campos[2] < $campos[1]) {
            $this->error($numero, 'el fin no puede ser anterior al inicio');
        }

        $hito = mb_strtolower($campos[3]);

        if (! in_array($hito, [...self::SI, ...self::NO], true)) {
            $this->error($numero, 'el último campo es «sí» o «no» (si es un hito)');
        }

        return ['nombre' => $campos[0], 'inicio' => $campos[1], 'fin' => $campos[2], 'es_hito' => in_array($hito, self::SI, true)];
    }

    /**
     * @param  list<string>  $campos
     * @return array{concepto: string, monto: float}
     */
    private function partida(int $numero, array $campos): array
    {
        $monto = str_replace(',', '.', $campos[1]);

        if (! is_numeric($monto) || (float) $monto < 0) {
            $this->error($numero, 'el monto debe ser un número de 0 o más');
        }

        return ['concepto' => $campos[0], 'monto' => (float) $monto];
    }

    private function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    /**
     * @throws ValidationException
     */
    private function error(int $numero, string $problema): never
    {
        throw ValidationException::withMessages(['contenido' => "Línea {$numero}: {$problema}."]);
    }
}
