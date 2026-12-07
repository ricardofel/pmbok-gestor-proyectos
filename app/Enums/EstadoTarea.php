<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de una tarea: las columnas del tablero Kanban (spec 020, research R3).
 */
enum EstadoTarea: string
{
    case PorHacer = 'por_hacer';
    case EnCurso = 'en_curso';
    case Hecha = 'hecha';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PorHacer => 'Por hacer',
            self::EnCurso => 'En curso',
            self::Hecha => 'Hecha',
        };
    }
}
