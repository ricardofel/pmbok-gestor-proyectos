<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de una solicitud de cambio sobre una línea base.
 */
enum EstadoSolicitudCambio: string
{
    case Propuesta = 'propuesta';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Propuesta => 'Propuesta',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
        };
    }
}
