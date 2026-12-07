<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Escala del poder y del interés de un interesado: los cuadrantes de la matriz de 2 × 2 (spec 020, research R3).
 */
enum Nivel: string
{
    case Bajo = 'bajo';
    case Alto = 'alto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bajo => 'Bajo',
            self::Alto => 'Alto',
        };
    }
}
