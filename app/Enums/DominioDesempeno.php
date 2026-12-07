<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Los 8 dominios de desempeño del PMBOK 7 a los que pertenece un entregable obligatorio.
 */
enum DominioDesempeno: string
{
    case Interesados = 'interesados';
    case Equipo = 'equipo';
    case EnfoqueYCicloDeVida = 'enfoque_y_ciclo_de_vida';
    case Planificacion = 'planificacion';
    case TrabajoDelProyecto = 'trabajo_del_proyecto';
    case Entrega = 'entrega';
    case Medicion = 'medicion';
    case Incertidumbre = 'incertidumbre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Interesados => 'Interesados',
            self::Equipo => 'Equipo',
            self::EnfoqueYCicloDeVida => 'Enfoque de desarrollo y ciclo de vida',
            self::Planificacion => 'Planificación',
            self::TrabajoDelProyecto => 'Trabajo del proyecto',
            self::Entrega => 'Entrega',
            self::Medicion => 'Medición',
            self::Incertidumbre => 'Incertidumbre',
        };
    }
}
