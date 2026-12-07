<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Acciones que quedan en la bitácora (RQ-02). Cada spec añade las suyas.
 */
enum AccionAuditoria: string
{
    case Alta = 'alta';
    case Edicion = 'edicion';
    case CambioRol = 'cambio_rol';
    case Baja = 'baja';
    case Reactivacion = 'reactivacion';
    case InicioSesion = 'inicio_sesion';
    case CierreSesion = 'cierre_sesion';
    case RestablecimientoContrasena = 'restablecimiento_contrasena';
    case AsignacionGerente = 'asignacion_gerente';
    case EntregableCompletado = 'entregable_completado';
    case EntregablePendiente = 'entregable_pendiente';
    case PropuestaAvance = 'propuesta_avance';
    case AprobacionAvance = 'aprobacion_avance';
    case RechazoAvance = 'rechazo_avance';
    case AprobacionActa = 'aprobacion_acta';
    case PropuestaLineaBase = 'propuesta_linea_base';
    case AprobacionLineaBase = 'aprobacion_linea_base';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Edicion => 'Edición',
            self::CambioRol => 'Cambio de rol',
            self::Baja => 'Baja',
            self::Reactivacion => 'Reactivación',
            self::InicioSesion => 'Inicio de sesión',
            self::CierreSesion => 'Cierre de sesión',
            self::RestablecimientoContrasena => 'Restablecimiento de contraseña',
            self::AsignacionGerente => 'Asignación de gerente',
            self::EntregableCompletado => 'Entregable completado',
            self::EntregablePendiente => 'Entregable pendiente',
            self::PropuestaAvance => 'Propuesta de avance de fase',
            self::AprobacionAvance => 'Aprobación de avance de fase',
            self::RechazoAvance => 'Rechazo de avance de fase',
            self::AprobacionActa => 'Aprobación de acta de constitución',
            self::PropuestaLineaBase => 'Propuesta de línea base',
            self::AprobacionLineaBase => 'Aprobación de línea base',
        };
    }
}
