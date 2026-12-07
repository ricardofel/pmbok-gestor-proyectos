<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un riesgo del registro de riesgos.
 */
enum EstadoRiesgo: string
{
    case Abierto = 'abierto';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::Cerrado => 'Cerrado',
        };
    }
}
