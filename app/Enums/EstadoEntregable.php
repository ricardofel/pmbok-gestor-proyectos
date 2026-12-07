<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un entregable ante el cliente.
 */
enum EstadoEntregable: string
{
    case Pendiente = 'pendiente';
    case Presentado = 'presentado';
    case Aceptado = 'aceptado';
    case Rechazado = 'rechazado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Presentado => 'Presentado',
            self::Aceptado => 'Aceptado',
            self::Rechazado => 'Rechazado',
        };
    }
}
