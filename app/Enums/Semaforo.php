<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Color de un indicador del CMI (spec 005, data-model.md), ordenado por gravedad.
 */
enum Semaforo: string
{
    case Verde = 'verde';
    case Amarillo = 'amarillo';
    case Rojo = 'rojo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Amarillo => 'Amarillo',
            self::Rojo => 'Rojo',
        };
    }

    public function gravedad(): int
    {
        return match ($this) {
            self::Verde => 0,
            self::Amarillo => 1,
            self::Rojo => 2,
        };
    }

    public function esAlerta(): bool
    {
        return $this !== self::Verde;
    }
}
