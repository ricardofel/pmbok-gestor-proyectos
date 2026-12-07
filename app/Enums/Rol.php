<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rol global de un usuario (R-002, ADR-003). Un usuario sin rol global solo entra
 * en los proyectos donde tiene una membresía.
 */
enum Rol: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Administrador => 'Gerente de proyecto',
        };
    }
}
