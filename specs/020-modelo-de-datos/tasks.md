# Tasks: Modelo de datos de las fases

**Input**: Design documents from `specs/020-modelo-de-datos/`
**Prerequisites**: plan.md, spec.md, research.md, data-model.md

**Tests**: obligatorias y antes que el código (constitución, test-first).

## Phase 1: Setup

- [x] T001 Crear `.specify/feature.json` apuntando a `specs/020-modelo-de-datos` y la rama `feat/020-modelo-de-datos` sobre `main`

## Phase 2: Foundational

- [x] T002 [P] Enumerados con `etiqueta()` en `app/Enums/` (data-model.md, «Enumerados»: `TipoLineaBase`, `EnfoqueDesarrollo`, `Nivel`, `ResponsabilidadRaci`, `EstadoTarea`, `PrioridadIncidente`, `EstadoIncidente`, `EstadoEntregable`, `EstadoSolicitudCambio`, `EstadoRiesgo`, `Severidad`; research R3)

## Phase 3: User Story 1 - Un modelo común para las specs de fase (P1) 🎯 MVP

**Goal**: las 9 colecciones con sus índices, los modelos con sus relaciones y los campos embebidos de `Proyecto`.
**Independent Test**: escenarios 1 a 4 de la historia 1 de spec.md.

- [x] T003 [P] [US1] Pruebas de las colecciones y los índices tras `migrate:fresh` en `tests/Feature/ModeloDeDatos/ColeccionesTest.php` (data-model.md, el «Índice» de cada colección; FR-002)
- [x] T004 [P] [US1] Pruebas de las relaciones de `Proyecto` (solo sus datos), de las fábricas y de los casts de los enumerados en `tests/Feature/ModeloDeDatos/RelacionesTest.php` (data-model.md, «Colecciones propias» y «Fábricas»; FR-004 y FR-008)
- [x] T005 [P] [US1] Pruebas de los campos embebidos (`acta`, `interesados`, `plan`, `informe_final`) y de un proyecto sin ellos en `tests/Feature/ModeloDeDatos/EmbebidosTest.php` (data-model.md, «Embebido en `proyectos`»)
- [x] T006 [US1] Migración `database/migrations/2026_12_07_000003_crear_colecciones_de_las_fases.php` con las 9 colecciones y sus índices (data-model.md, el «Índice» de cada colección)
- [x] T007 [P] [US1] Modelos `LineaBase`, `Tarea`, `RegistroHoras`, `Incidente`, `Entregable`, `SolicitudCambio`, `Riesgo`, `LeccionAprendida` y `CorteValorGanado` en `app/Models/` (data-model.md, «Colecciones propias»; research R1 y R2)
- [x] T008 [US1] `Proyecto`: campos embebidos con sus tipos de PHPStan y relaciones con las 9 colecciones en `app/Models/Proyecto.php` (data-model.md, `acta`, `interesados[]`, `plan`, `informe_final`; research R4 y R6)
- [x] T009 [P] [US1] Fábricas de los modelos nuevos y estados `conActa`, `conInteresados` y `conPlan` en `database/factories/` (data-model.md, «Fábricas»)

## Phase 4: User Story 2 - Cálculos básicos con valores conocidos (P1)

**Goal**: severidad, índices del corte y línea base vigente probados con números conocidos.
**Independent Test**: escenarios 1 a 4 de la historia 2 de spec.md.

- [x] T010 [P] [US2] Pruebas de `Riesgo::severidad()`, `nivel()` y `esAlto()`, y de `Severidad::desde()` en `tests/Feature/ModeloDeDatos/CalculosTest.php` (data-model.md, `Riesgo`; FR-005)
- [x] T011 [P] [US2] Pruebas de los índices de `CorteValorGanado`, incluidas las divisiones por cero, en `tests/Feature/ModeloDeDatos/CalculosTest.php` (data-model.md, `CorteValorGanado`; FR-006)
- [x] T012 [P] [US2] Pruebas de `LineaBase::vigenteDe()` y `montoTotal()`, y del índice único de versión, en `tests/Feature/ModeloDeDatos/CalculosTest.php` (data-model.md, `LineaBase`; FR-007)
- [x] T013 [US2] Métodos de cálculo en `app/Models/Riesgo.php`, `app/Models/CorteValorGanado.php`, `app/Models/LineaBase.php` y `app/Enums/Severidad.php`

## Phase 5: Polish & Cross-Cutting Concerns

- [x] T014 Pint, Larastan nivel 6 y toda la suite de Pest en verde, con cobertura (SC-003)
- [x] T015 Fila «Modelos (`modelos`)» de la sección 10 de `plan.md` y línea de la 020 en `CLAUDE.md`

## Dependencies

- T002 antes que todo lo demás, porque los modelos y las pruebas usan los enumerados.
- Las pruebas de cada historia van antes que su implementación: T003 a T005 antes que T006 a T009, y T010 a T012 antes que T013.
- La US2 usa los modelos de la US1.

## Parallel Example

```text
T003, T004 y T005: pruebas de la US1 en archivos distintos
T007 y T009: modelos y fábricas, una vez escritas las pruebas
```

## Implementation Strategy

Una sola entrega: la 020 es pequeña y su valor está en tenerla completa antes de que empiecen 004 y 007.
