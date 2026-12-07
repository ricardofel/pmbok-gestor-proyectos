# Implementation Plan: Ejecución y Seguimiento

**Branch**: `feat/007-ejecucion-y-seguimiento` | **Date**: 2026-12-07 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `specs/007-ejecucion-y-seguimiento/spec.md`

## Summary

Añade el trabajo de la Ejecución y del Seguimiento y control sobre el modelo de la 020 en dos pantallas por proyecto:
- **Ejecución:** Kanban de tareas con horas y costos, entregables con la conformidad del cliente, e incidentes.
- **Seguimiento y control:** cortes de valor ganado con semáforo, solicitudes de cambio que versionan la línea base, historial de versiones y estado de los riesgos.

Cinco servicios con un guardián común de la fase (research R1). Cada acción queda en la bitácora y marca, cuando procede, el entregable obligatorio de su fase.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 13
**Primary Dependencies**: `mongodb/laravel-mongodb`; base visual de la 017 (componentes Blade). Ninguna dependencia nueva
**Storage**: MongoDB 8.0, con las colecciones de la 020. Sin colecciones ni campos nuevos
**Testing**: Pest con PCOV; base `pmbok_test` con `VaciaLaBaseDeDatos`
**Target Platform**: Docker Compose (PHP-FPM y Nginx)
**Project Type**: aplicación web MVC con Blade
**Performance Goals**: cada pantalla hace un número fijo de consultas por colección (sin N+1)
**Constraints**: sin transacciones (P-09, research R5); sin JavaScript propio; sin cambios en `docs/`
**Scale/Scope**: 6 servicios, 8 controladores, 2 pantallas, 15 rutas y 13 acciones nuevas en la bitácora

## Constitution Check

- **Test-first** (principio I): las pruebas de cada historia se escriben antes que su servicio y su controlador. ✅
- **Aislamiento y permisos** (principio II): `ProyectoPolicy` (`view`, `update`, `aprobar`) en la ruta y en el servicio. Un registro de otro proyecto da 404. Cada regla tiene una prueba de permitido y otra de denegado (SC-003). ✅
- **Trazabilidad** (principio III): cada cambio pasa por `Auditoria::registrar()` con 13 acciones nuevas (research R8). ✅
- **Cálculos probados** (principio IV): PV, EV, AC, los índices y el semáforo, con casos numéricos conocidos (SC-001). ✅
- **Arquitectura** (principio VII): implementa CU-19 a CU-26 sobre las clases de la 020. Los servicios son el componente `servicios-dominio` de ADR-001. `docs/` no se toca. ✅
- **Specs pequeñas** (principio VIII): es la unión de 007 y 008 que decidió el recorte (sección 3.7 del plan), sin Kanban de arrastrar, sin adjuntos y sin cortes de días pasados. ✅

## Project Structure

### Documentation (this feature)

```text
specs/007-ejecucion-y-seguimiento/
├── spec.md
├── plan.md
├── research.md
├── contracts/rutas-y-permisos.md
├── checklists/requirements.md
└── tasks.md
```

No hay `data-model.md` propio: el contrato de datos es `specs/020-modelo-de-datos/data-model.md`.

### Source Code (repository root)

```text
app/Enums/AccionAuditoria.php                 # + 13 acciones
app/Services/FaseDeTrabajo.php                # guardián de la fase y entregables obligatorios
app/Services/Tareas.php
app/Services/EntregasAlCliente.php
app/Services/IncidentesYRiesgos.php
app/Services/ValorGanado.php
app/Services/ControlDeCambios.php
app/Services/ContenidoDeLineaBase.php         # texto ↔ snapshot (research R4)
app/Http/Controllers/{Ejecucion,Seguimiento,Tarea,Entregable,Incidente,Riesgo,CorteValorGanado,SolicitudCambio}Controller.php
app/Http/Requests/Ejecucion/                  # un FormRequest por formulario
config/indicadores.php                        # + indices_de_desempeno
resources/views/ejecucion/                    # show + parciales
resources/views/seguimiento/                  # show + parciales
resources/views/proyectos/show.blade.php      # botones a las dos pantallas
routes/web.php
tests/Feature/Ejecucion/
```

**Structure Decision**: la del proyecto desde la spec 001 (Laravel MVC con Services) y los componentes de la 017.

## Complexity Tracking

Sin desviaciones de la constitución.
