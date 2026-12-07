<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Responsabilidad de una persona en una actividad de la matriz RACI.
 */
enum ResponsabilidadRaci: string
{
    case Responsable = 'R';
    case Aprobador = 'A';
    case Consultado = 'C';
    case Informado = 'I';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable',
            self::Aprobador => 'Aprobador',
            self::Consultado => 'Consultado',
            self::Informado => 'Informado',
        };
    }
}
