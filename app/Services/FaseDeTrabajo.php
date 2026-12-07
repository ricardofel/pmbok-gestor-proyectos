<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Validation\ValidationException;

/**
 * Lo que comparten los servicios de la Ejecución y del Seguimiento y control (spec 007,
 * research R1 y R6): en qué fases se trabaja y cuándo se completa un entregable obligatorio.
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
