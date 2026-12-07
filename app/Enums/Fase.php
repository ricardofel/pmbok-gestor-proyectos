<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Las 5 fases del ciclo de vida de un proyecto, en orden (R-003, estados de Proyecto).
 */
enum Fase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoYControl = 'seguimiento_y_control';
    case Cierre = 'cierre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::SeguimientoYControl => 'Seguimiento y control',
            self::Cierre => 'Cierre',
        };
    }

    /**
     * Posición en el ciclo, de 0 (Inicio) a 4 (Cierre).
     */
    public function posicion(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * La fase que sigue, o null después del Cierre.
     */
    public function siguiente(): ?self
    {
        return self::cases()[$this->posicion() + 1] ?? null;
    }
}
