# Tasks: CMI básico de proyecto y de portafolio

**Input**: Design documents from `specs/005-cmi-basico/`
**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/rutas-y-permisos.md

**Tests**: obligatorias y antes que el código (constitución, test-first).

## Phase 1: Setup

- [x] T001 Crear `.specify/feature.json` apuntando a `specs/005-cmi-basico` y la rama `feat/005-cmi-basico` sobre la 003

## Phase 2: Foundational

- [x] T002 [P] Umbrales por defecto en `config/indicadores.php` (data-model.md, «Umbrales por defecto»; research R2)
- [x] T003 [P] Enum `Semaforo` con etiqueta y gravedad en `app/Enums/Semaforo.php` (data-model.md, `Semaforo`)
- [x] T004 Pruebas de la matriz `verCmi` y `ver-cmi-portafolio` en `tests/Feature/Policies/ProyectoPolicyTest.php` (contracts/rutas-y-permisos.md, «Matriz»)
- [x] T005 `verCmi` en `app/Policies/ProyectoPolicy.php` y la Gate `ver-cmi-portafolio` en `app/Providers/AppServiceProvider.php`

## Phase 3: User Story 1 - CMI de proyecto (P1) 🎯 MVP

**Goal**: el gerente asignado y el Superadmin ven fase, días, entregables y salud.
**Independent Test**: escenarios 1 a 5 de la historia 1 de spec.md.

- [x] T006 [P] [US1] Pruebas del servicio (semáforo en los umbrales, CMI de proyecto en curso, esperando y archivado, umbrales desde la configuración) en `tests/Feature/Cmi/IndicadoresTest.php`
- [x] T007 [P] [US1] Pruebas de la pantalla y del 403 en `tests/Feature/Cmi/CmiTest.php`
- [x] T008 [US1] `semaforo()` y `deProyecto()` en `app/Services/Indicadores.php` (data-model.md, «Indicador» y «CMI de proyecto»)
- [x] T009 [US1] `CmiController::proyecto` en `app/Http/Controllers/CmiController.php` y la ruta `proyectos.cmi` en `routes/web.php`
- [x] T010 [US1] Vistas `resources/views/cmi/proyecto.blade.php`, `cmi/_semaforo.blade.php` y `cmi/_indicador.blade.php`, y el enlace desde `proyectos/show.blade.php`

## Phase 4: User Story 2 - CMI de portafolio (P1)

**Goal**: el Superadmin ve totales, distribuciones y alertas con enlace.
**Independent Test**: escenarios 1 a 3 de la historia 2 de spec.md.

- [x] T011 [P] [US2] Pruebas de `dePortafolio()` en `tests/Feature/Cmi/IndicadoresTest.php` y de la pantalla y el 403 en `tests/Feature/Cmi/CmiTest.php`
- [x] T012 [US2] `dePortafolio()` en `app/Services/Indicadores.php` (data-model.md, «CMI de portafolio»)
- [x] T013 [US2] `CmiController::portafolio` y la ruta `cmi.portafolio`
- [x] T014 [US2] Vistas `resources/views/cmi/portafolio.blade.php` y `cmi/_barras.blade.php`, el enlace del menú en `layouts/app.blade.php` y los estilos de barras y semáforo en `partials/estilos.blade.php`

## Phase 5: Polish

- [x] T015 Pint, Larastan y Pest con cobertura ≥ 80 % en `Indicadores` y `ProyectoPolicy`
- [x] T016 Recorrer `quickstart.md` contra la aplicación en marcha
- [x] T017 README, CLAUDE.md y sección 10 de `plan.md` (CU-30, CU-31, `svc-indicadores` y `graficas-cmi`)

## Dependencies

- Phase 2 antes que las historias. US1 y US2 comparten el servicio, pero cada una se prueba sola. T015 a T017, al final.
