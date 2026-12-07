<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enfoque de desarrollo del proyecto, elegido en la Planificación.
 */
enum EnfoqueDesarrollo: string
{
    case Predictivo = 'predictivo';
    case Agil = 'agil';
    case Hibrido = 'hibrido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Predictivo => 'Predictivo',
            self::Agil => 'Ágil',
            self::Hibrido => 'Híbrido',
        };
    }
}
