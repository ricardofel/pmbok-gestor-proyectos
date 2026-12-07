# Implementation Plan: Modelo de datos de las fases

**Branch**: `feat/020-modelo-de-datos` | **Date**: 2026-12-07 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `specs/020-modelo-de-datos/spec.md`

## Summary

Crea los modelos de Eloquent, los enumerados, una migración con las 9 colecciones y sus índices, y las fábricas de las clases de Inicio a Cierre. Lo que va dentro del proyecto (acta, interesados, plan con RACI e informe final) se añade a `Proyecto` como campos embebidos con sus tipos. Es la propuesta P1 del plan (recorte del 2026-12-07, sección 3.7) para que 004, 007, 009 y 010 trabajen en paralelo.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 13
**Primary Dependencies**: `mongodb/laravel-mongodb`; ninguna nueva
**Storage**: MongoDB 8.0. 9 colecciones nuevas y campos nuevos en `proyectos`
**Testing**: Pest con PCOV; base `pmbok_test` con `VaciaLaBaseDeDatos`
**Target Platform**: Docker Compose (PHP-FPM y Nginx)
**Project Type**: aplicación web MVC con Blade
**Performance Goals**: cada índice cubre la consulta que lo justifica en ADR-002
**Constraints**: sin cambios en la arquitectura de `docs/`; las pruebas existentes no cambian
**Scale/Scope**: 9 modelos, 11 enumerados, 1 migración, 9 fábricas; ninguna pantalla

## Constitution Check

- **Test-first**: las pruebas de colecciones, índices, relaciones y cálculos se escriben antes que los modelos. ✅
- **Cálculos con casos numéricos conocidos** (principio IV): severidad e índices del corte con valores fijos. ✅
- **Aislamiento** (principio II): no hay pantallas ni permisos. Las relaciones de `Proyecto` devuelven solo sus datos, y está probado. ✅
- **Trazabilidad** (principio III): no hay acciones de usuario, así que no hay bitácora. Cada spec de fase registra las suyas. ✅
- **Arquitectura** (principio VII): implementa las clases y el reparto de ADR-002 sin cambiarlos. Concreta P-14 (research R3) y lo del sponsor (R4) sin tocar el JSON. `docs/` no se toca. ✅
- **Specs pequeñas** (principio VIII): solo datos, sin reglas ni pantallas. ✅

## Project Structure

### Documentation (this feature)

```text
specs/020-modelo-de-datos/
├── spec.md
├── plan.md
├── research.md
├── data-model.md        # contrato para 004, 007, 009 y 010
├── checklists/requirements.md
└── tasks.md
```

### Source Code (repository root)

```text
app/Enums/                 # TipoLineaBase, EnfoqueDesarrollo, Nivel, ResponsabilidadRaci,
                           # EstadoTarea, PrioridadIncidente, EstadoIncidente, EstadoEntregable,
                           # EstadoSolicitudCambio, EstadoRiesgo, Severidad
app/Models/                # LineaBase, Tarea, RegistroHoras, Incidente, Entregable,
                           # SolicitudCambio, Riesgo, LeccionAprendida, CorteValorGanado;
                           # Proyecto (+ campos embebidos y relaciones)
database/migrations/2026_12_07_000003_crear_colecciones_de_las_fases.php
database/factories/        # una fábrica por modelo nuevo; ProyectoFactory + estados
tests/Feature/ModeloDeDatos/
```

**Structure Decision**: la del proyecto desde la spec 001 (Laravel MVC con Services). Esta spec no añade servicios.

## Complexity Tracking

Sin desviaciones de la constitución.
