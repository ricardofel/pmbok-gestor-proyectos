<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Nivel de la severidad de un riesgo (probabilidad × impacto, de 1 a 25; spec 020,
 * research R3). Con escalas de 1 a 5 el producto nunca vale 13 ni 14.
 */
enum Severidad: string
{
    case Baja = 'baja';
    case Media = 'media';
    case Alta = 'alta';

    public const DESDE_MEDIA = 5;

    public const DESDE_ALTA = 15;

    public static function desde(int $severidad): self
    {
        return match (true) {
            $severidad >= self::DESDE_ALTA => self::Alta,
            $severidad >= self::DESDE_MEDIA => self::Media,
            default => self::Baja,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja => 'Baja',
            self::Media => 'Media',
            self::Alta => 'Alta',
        };
    }
}
