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

    // Ejecución y Seguimiento (spec 007).
    case AltaTarea = 'alta_tarea';
    case MovimientoTarea = 'movimiento_tarea';
    case RegistroHoras = 'registro_horas';
    case AltaEntregable = 'alta_entregable';
    case PresentacionEntregable = 'presentacion_entregable';
    case ConformidadEntregable = 'conformidad_entregable';
    case AltaIncidente = 'alta_incidente';
    case ResolucionIncidente = 'resolucion_incidente';
    case CambioEstadoRiesgo = 'cambio_estado_riesgo';
    case CorteValorGanado = 'corte_valor_ganado';
    case PropuestaCambio = 'propuesta_cambio';
    case AprobacionCambio = 'aprobacion_cambio';
    case RechazoCambio = 'rechazo_cambio';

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
            self::AltaTarea => 'Alta de tarea',
            self::MovimientoTarea => 'Movimiento de tarea',
            self::RegistroHoras => 'Registro de horas',
            self::AltaEntregable => 'Alta de entregable',
            self::PresentacionEntregable => 'Presentación de entregable',
            self::ConformidadEntregable => 'Conformidad del cliente',
            self::AltaIncidente => 'Alta de incidente',
            self::ResolucionIncidente => 'Resolución de incidente',
            self::CambioEstadoRiesgo => 'Cambio de estado de riesgo',
            self::CorteValorGanado => 'Corte de valor ganado',
            self::PropuestaCambio => 'Propuesta de cambio',
            self::AprobacionCambio => 'Aprobación de cambio',
            self::RechazoCambio => 'Rechazo de cambio',
        };
    }
}
