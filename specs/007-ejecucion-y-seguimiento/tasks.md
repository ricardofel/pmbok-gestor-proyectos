# Tasks: Ejecución y Seguimiento

**Input**: Design documents from `specs/007-ejecucion-y-seguimiento/`
**Prerequisites**: plan.md, spec.md, research.md, contracts/rutas-y-permisos.md; datos en `specs/020-modelo-de-datos/data-model.md`

**Tests**: obligatorias y antes que el código (constitución, test-first).

## Phase 1: Setup

- [x] T001 Rama `feat/007-ejecucion-y-seguimiento` sobre `main` con la 017 y la 020, y `.specify/feature.json` apuntando a `specs/007-ejecucion-y-seguimiento`

## Phase 2: Foundational

- [x] T002 Las 13 acciones nuevas con su etiqueta en `app/Enums/AccionAuditoria.php` (research R8)
- [x] T003 Helper `proyectoEnTrabajo()` en `tests/Pest.php`: proyecto en una fase con su gerente, un Aprobador y un Miembro
- [x] T004 Pruebas de `FaseDeTrabajo` (fases permitidas, archivado y entregable que se marca o no) en `tests/Feature/Ejecucion/FaseDeTrabajoTest.php` (FR-002 y FR-015; research R6)
- [x] T005 `app/Services/FaseDeTrabajo.php`

## Phase 3: User Story 1 - Tareas en un Kanban y registro de horas (P1) 🎯 MVP

**Goal**: el gerente crea tareas, las mueve entre columnas y registra horas y costos.
**Independent Test**: historia 1 de spec.md.

- [x] T006 [P] [US1] Pruebas del servicio y de las rutas de tareas y horas en `tests/Feature/Ejecucion/TareasTest.php`:
  - validación, reglas de avance, fase, permisos (403 y 404), bitácora y entregable obligatorio;
  - campos de data-model.md `Tarea.titulo`, `Tarea.estado`, `Tarea.avance`, `Tarea.responsable_id`, `Tarea.fecha_inicio`, `Tarea.fecha_fin`, `RegistroHoras.fecha`, `RegistroHoras.horas` y `RegistroHoras.costo`;
  - FR-001 a FR-005.
- [x] T007 [US1] `app/Services/Tareas.php` (crear, mover y registrarHoras)
- [x] T008 [US1] `GuardarTareaRequest`, `MoverTareaRequest` y `RegistrarHorasRequest` en `app/Http/Requests/Ejecucion/` (contrato, «Validación»)
- [x] T009 [US1] `TareaController` y `EjecucionController`, y sus rutas en `routes/web.php` (contrato, «Pantallas» y «Acciones»)
- [x] T010 [US1] Pantalla `resources/views/ejecucion/show.blade.php` con el parcial `_tablero` y los botones en `resources/views/proyectos/show.blade.php`

## Phase 4: User Story 2 - Valor ganado con semáforos (P1)

**Goal**: cortes de valor ganado con CPI y SPI en semáforo.
**Independent Test**: historia 2 de spec.md (PV 500, EV 400, AC 500, CPI 0,80, SPI 0,80 y EAC 1250).

- [x] T011 [P] [US2] Pruebas en `tests/Feature/Ejecucion/ValorGanadoTest.php`:
  - del cálculo, con casos conocidos;
  - del semáforo;
  - del corte único por día, de la línea base que falta y de los permisos.

  Campos de data-model.md `CorteValorGanado.fecha_corte`, `.bac`, `.pv`, `.ev` y `.ac`, y `LineaBase.snapshot`. Cubre FR-006 y FR-007, y research R2 y R3.
- [x] T012 [US2] Umbrales `indices_de_desempeno` en `config/indicadores.php` y `app/Services/ValorGanado.php`
- [x] T013 [US2] `CorteValorGanadoController`, `SeguimientoController` y sus rutas
- [x] T014 [US2] Pantalla `resources/views/seguimiento/show.blade.php` con el parcial `_valor-ganado`

## Phase 5: User Story 3 - Solicitudes de cambio que versionan la línea base (P1)

**Goal**: proponer, aprobar y rechazar cambios; la aprobación crea la versión siguiente.
**Independent Test**: historia 3 de spec.md (costo de 1000 a 1200, versión 2 vigente).

- [x] T015 [P] [US3] Pruebas de `ContenidoDeLineaBase` (texto ↔ snapshot de cada tipo y errores por línea) en `tests/Feature/Ejecucion/ContenidoDeLineaBaseTest.php`. Campos de data-model.md `LineaBase.snapshot` y `SolicitudCambio.snapshot_propuesto`. Cubre FR-008 y research R4.
- [x] T016 [P] [US3] Pruebas en `tests/Feature/Ejecucion/ControlDeCambiosTest.php`:
  - propuesta;
  - aprobación con la versión nueva y la anterior intacta;
  - rechazo con motivo;
  - una sola decisión;
  - el gerente que no aprueba, los permisos, la bitácora y el entregable obligatorio.

  Campos de data-model.md `SolicitudCambio.estado`, `.resuelta_por`, `.fecha_resolucion`, `.motivo_rechazo` y `.linea_base_id`, y `LineaBase.version`, `.vigente` y `.solicitud_cambio_id`. Cubre FR-008 a FR-010 y SC-002.
- [x] T017 [US3] `app/Services/ContenidoDeLineaBase.php` y `app/Services/ControlDeCambios.php` (research R5)
- [x] T018 [US3] `ProponerCambioRequest` y `RechazarCambioRequest`, `SolicitudCambioController` y sus rutas
- [x] T019 [US3] Parciales `_cambios` y `_lineas-base` en la pantalla de Seguimiento y control

## Phase 6: User Story 4 - Entregables con la conformidad del cliente (P2)

**Goal**: crear, presentar y registrar la conformidad de los entregables.
**Independent Test**: historia 4 de spec.md.

- [x] T020 [P] [US4] Pruebas en `tests/Feature/Ejecucion/EntregasAlClienteTest.php`. Campos de data-model.md `Entregable.nombre`, `Entregable.estado` y `Entregable.evidencias`. Cubre FR-011.
- [x] T021 [US4] `app/Services/EntregasAlCliente.php`, `GuardarEntregableRequest` y `ConformidadRequest`, `EntregableController` y sus rutas
- [x] T022 [US4] Parcial `_entregables` en la pantalla de Ejecución

## Phase 7: User Story 5 - Incidentes y seguimiento de riesgos (P2)

**Goal**: registrar y resolver incidentes, y cerrar o reabrir riesgos.
**Independent Test**: historia 5 de spec.md.

- [x] T023 [P] [US5] Pruebas en `tests/Feature/Ejecucion/IncidentesYRiesgosTest.php`. Campos de data-model.md `Incidente.descripcion`, `.prioridad`, `.responsable`, `.estado`, `.resolucion` y `.fecha_resolucion`, y `Riesgo.estado`. Cubre FR-012 y FR-013.
- [x] T024 [US5] `app/Services/IncidentesYRiesgos.php`, sus FormRequest, `IncidenteController`, `RiesgoController` y sus rutas
- [x] T025 [US5] Parciales `_incidentes` (Ejecución) y `_riesgos` (Seguimiento y control)

## Phase 8: Polish & Cross-Cutting Concerns

- [x] T026 Pruebas de las dos pantallas: quién las ve (gerente, equipo y Superadmin), 403 para el resto, formularios solo para quien puede usarlos y aviso fuera de fase. Van en `tests/Feature/Ejecucion/PantallasTest.php` (FR-001 y FR-016)
- [x] T027 Pint, Larastan nivel 6 y Pest con cobertura ≥ 80 %
- [ ] T028 Revisión de código y correcciones
- [x] T029 `CLAUDE.md` (línea de la 007) y la sección 10 de `plan.md`

## Dependencies & Execution Order

- **Fase 2** antes que todo: `FaseDeTrabajo` y las acciones de la bitácora.
- **US1:** es el MVP y la fuente del EV y del AC.
- **US2** usa las tareas y las horas de US1.
- **US3** es independiente de US1 y de US2.
- **US4 y US5** son independientes entre sí y de las demás.
- **Pantallas:** Ejecución se arma en US1, US4 y US5; Seguimiento y control, en US2, US3 y US5.
