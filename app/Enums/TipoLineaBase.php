<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipo de línea base (ADR-005): cada una se versiona por separado.
 */
enum TipoLineaBase: string
{
    case Alcance = 'alcance';
    case Cronograma = 'cronograma';
    case Costo = 'costo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alcance => 'Alcance',
            self::Cronograma => 'Cronograma',
            self::Costo => 'Costo',
        };
    }
}
