# Tasks: integración final, datos de demostración y documentación (spec 013)

**Input**: `specs/013-integracion-y-demo/` (spec, plan, research, data-model, contrato y quickstart)
**Tests**: obligatorias y antes que el código (constitución, test-first).

> **Estado (2026-12-07):** se adelantó todo lo que no depende de las specs de Daniel, sobre la base de 001, 002, 003 y 005. Lo bloqueado espera a 004, 006 a 009, 011, 016 y 018, y se completa cuando se fusionen.

## Phase 1: Setup

- [x] T001 Integrar 001 a 005 en la rama `feat/013-integracion-y-demo` (merge commit, sin reescribir la historia)

## Phase 2: Historia 1 · Datos de demostración (P1)

- [x] T002 [P] [US1] Pruebas de la forma de los datos en `tests/Feature/Demo/DatosDemoTest.php`: 19 usuarios, membresías, 5 proyectos por fase con verde, amarillo y rojo, aprobaciones en el historial y en la bitácora, y el 403 del gerente 2 (data-model.md, «Reglas de validación»)
- [x] T003 [US1] `database/seeders/Demo/UsuariosDemo.php` (data-model.md, «Usuarios»)
- [x] T004 [US1] `database/seeders/Demo/ProyectosDemo.php`: registro, equipo y avance de fase con `Portafolio`, `EquipoDelProyecto` y `Fases`, con el reloj movido hacia atrás para que el CMI de la 005 dé los colores del data-model (research 2 a 4)
- [x] T005 [US1] `database/seeders/DemoSeeder.php`, con la contraseña común en `DemoSeeder::CONTRASENA`
- [ ] T006 [US1] **Bloqueada (004):** P1 con el acta en borrador y los interesados
- [ ] T007 [US1] **Bloqueada (006):** P2 con EDT, cronograma y riesgos con severidad, y las líneas base sin proponer
- [ ] T008 [US1] **Bloqueada (007):** P3 con tareas en el Kanban, horas y costos, y un entregable presentado pendiente de conformidad
- [ ] T009 [US1] **Bloqueada (008):** P4 con valor ganado desviado en costo y plazo; el rojo debe salir también del EVM
- [ ] T010 [US1] **Bloqueada (009):** P5 con todos los entregables aceptados y los obligatorios del cierre listos
- [ ] T011 [US1] Al hacer T006 a T010, sustituir en `ProyectosDemo::completar()` la marca a mano de cada entregable por la creación y aprobación de su artefacto

## Phase 3: Historia 2 · Reinicio (P1)

- [x] T012 [P] [US2] Pruebas del contrato en `tests/Feature/Demo/ReiniciarDemoTest.php`: idempotencia, borra lo creado a mano, «no» sin `--force` no toca nada y el resumen
- [x] T013 [US2] `app/Console/Commands/ReiniciarDemo.php` (`demo:reiniciar`, contracts/comando-demo-reiniciar.md). En el entorno local tarda unos 1,1 s.

## Phase 4: Historia 3 · Recorrido completo (P1)

- [x] T014 [US3] `tests/Feature/Recorrido/CicloDeVidaCompletoTest.php`: de Inicio a Cierre por HTTP; el gerente propone y el Aprobador aprueba; con un obligatorio pendiente no se avanza (FR-007, FR-008)
- [ ] T015 [US3] **Bloqueada (004 a 009):** en cada fase, sustituir en el recorrido la marca a mano por el artefacto real
- [ ] T016 [US3] **Bloqueada (016):** comprobar que el recorrido corre en el check de tests del CI

## Phase 5: Historia 4 · Documentación (P2)

- [x] T017 [US4] README: sección «Datos de demostración» con el comando, la advertencia, la contraseña común y las tablas de usuarios y proyectos (FR-006, FR-009)
- [x] T018 [US4] `GUIA-DE-USO.md` con una sección por rol, enlazada desde el README (FR-010); lo que aún no existe va marcado como pendiente
- [ ] T019 [US4] **Bloqueada (015, 016, 018 y 019):** en el README, las variables nuevas, Mailpit, SonarQube, Prometheus y Grafana; en la guía, quitar los «pendiente»

## Phase 6: Historia 5 · Ensayo (P3)

- [ ] T020 [US5] **Bloqueada (todo lo anterior):** ensayar el guion de la sección 11.1 y el plan B de la 11.2 sin wifi, anotar el tiempo en el PR y guardar la grabación de respaldo (FR-011)

## Dependencies

- T002 a T005, T012 a T014, T017 y T018 están hechas y en verde.
- Cada tarea bloqueada se desbloquea al fusionarse la spec que indica.
- T020 va al final.
