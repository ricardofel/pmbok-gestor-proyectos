<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Usuario;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Lo que comparten los servicios de la Ejecución y del Seguimiento y control (spec 007,
 * research R1 y R6): en qué fases se trabaja, cómo cambia de estado un registro sin pisar
 * otro envío y cuándo se completa un entregable obligatorio.
 */
final class FaseDeTrabajo
{
    /**
     * Clave de los errores que no son de un campo: las pantallas la muestran arriba.
     */
    public const ERROR = 'accion';

    private const FASES = [Fase::Ejecucion, Fase::SeguimientoYControl];

    public function __construct(private readonly Fases $fases) {}

    public function admiteCambios(Proyecto $proyecto): bool
    {
        return ! $proyecto->estaArchivado() && in_array($proyecto->fase_actual, self::FASES, true);
    }

    /**
     * @throws ValidationException si el proyecto está archivado o en otra fase (FR-002)
     */
    public function asegurar(Proyecto $proyecto): void
    {
        if ($proyecto->estaArchivado()) {
            throw ValidationException::withMessages([self::ERROR => 'El proyecto está archivado y ya no admite cambios.']);
        }

        if (! in_array($proyecto->fase_actual, self::FASES, true)) {
            throw ValidationException::withMessages([
                self::ERROR => "Esto es trabajo de la Ejecución y del Seguimiento y control, y el proyecto está en {$proyecto->fase_actual->etiqueta()}.",
            ]);
        }
    }

    /**
     * Aplica los cambios solo si el registro sigue en uno de los estados de origen. Sin
     * transacciones (P-09), la actualización condicional impide que dos envíos a la vez
     * (dos pestañas, dos Aprobadores) hagan la misma transición dos veces.
     *
     * @param  list<BackedEnum>  $desde
     * @param  array<string, mixed>  $cambios  valores tal como se guardan: enumerados con `->value`,
     *                                         fechas con `fromDateTime()` y operadores como `$push`
     *
     * @throws ValidationException con `$error` si el registro ya no estaba en esos estados
     */
    public function transitar(Model $registro, array $desde, array $cambios, string $error): void
    {
        $cambiados = $registro->newQuery()
            ->whereKey($registro->getKey())
            ->whereIn('estado', array_map(fn (BackedEnum $estado): string|int => $estado->value, $desde))
            ->update($cambios);

        if ($cambiados === 0) {
            throw ValidationException::withMessages([self::ERROR => $error]);
        }

        $registro->refresh();
    }

    /**
     * Completa el entregable obligatorio si el proyecto está en curso y la fase actual lo
     * tiene sin completar. Si no, no hace nada: el trabajo del gerente ya se guardó (FR-015).
     */
    public function completar(Usuario $autor, Proyecto $proyecto, string $clave): void
    {
        if ($proyecto->estado !== EstadoProyecto::EnCurso) {
            return;
        }

        foreach ($proyecto->faseEnCurso()['entregables'] as $entregable) {
            if ($entregable['clave'] === $clave && ! $entregable['completado']) {
                $this->fases->marcarEntregable($autor, $proyecto, $clave, true);

                return;
            }
        }
    }
}
