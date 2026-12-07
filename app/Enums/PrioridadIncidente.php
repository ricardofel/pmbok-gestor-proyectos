<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Prioridad de un incidente.
 */
enum PrioridadIncidente: string
{
    case Baja = 'baja';
    case Media = 'media';
    case Alta = 'alta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja => 'Baja',
            self::Media => 'Media',
            self::Alta => 'Alta',
        };
    }
}
