<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Papel de un usuario en un proyecto concreto, por membresía (DE-01 a DE-03).
 */
enum RolProyecto: string
{
    case Aprobador = 'aprobador';
    case Miembro = 'miembro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Aprobador => 'Aprobador',
            self::Miembro => 'Miembro',
        };
    }
}
