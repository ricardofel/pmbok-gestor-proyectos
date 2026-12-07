<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un incidente: abierto hasta que se registra su resolución.
 */
enum EstadoIncidente: string
{
    case Abierto = 'abierto';
    case Resuelto = 'resuelto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::Resuelto => 'Resuelto',
        };
    }
}
