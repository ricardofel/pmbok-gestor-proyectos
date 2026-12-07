<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un proyecto en el portafolio (spec 003, research R3). «Archivado» es el
 * estado final del ciclo de vida: solo lectura.
 */
enum EstadoProyecto: string
{
    case EnCurso = 'en_curso';
    case PendienteAprobacion = 'pendiente_aprobacion';
    case Archivado = 'archivado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnCurso => 'En curso',
            self::PendienteAprobacion => 'Esperando aprobación',
            self::Archivado => 'Archivado',
        };
    }
}
