# Tareas: Fase de Inicio y Planificación (spec 004)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md) · **Pruebas primero** (constitución, principio IV).

## Fase 1: Pruebas primero (en rojo)

- [x] T001 [US1] Pruebas de servicio y pantallas de Inicio (`tests/Feature/Fases/InicioDelProyectoTest.php`): guardar acta, validación por campo, aprobación por Aprobador (403 a otros roles), re-edición invalida aprobación, interesados (alta, edición, baja), auditoría y entregables obligatorios (`acta-de-constitucion`, `registro-de-interesados`).
- [x] T002 [P] [US2] Pruebas de servicio y pantallas de Planificación — Plan, RACI y Riesgos (`tests/Feature/Fases/PlanYRiesgosTest.php`): guardar enfoque/comunicaciones/criterios, agregar/quitar RACI, registrar/editar/quitar riesgos con severidad y nivel, 403/404 por aislamiento, auditoría y entregables (`plan-del-proyecto`, `matriz-raci`, `registro-de-riesgos`).
- [x] T003 [P] [US3] Pruebas de líneas base iniciales (`tests/Feature/Fases/LineasBaseInicialesTest.php`): proponer/editar ítems de Alcance (EDT), Cronograma (actividades e hitos) y Costo (partidas y BAC); aprobar por Aprobador (403 a otros); impedir edición directa tras aprobación; auditoría y entregable `lineas-base-aprobadas`.

## Fase 2: Enumerado y servicios

- [x] T004 Añadir a `app/Enums/AccionAuditoria.php` los casos `AprobacionActa`, `PropuestaLineaBase` y `AprobacionLineaBase`.
- [x] T005 Implementar `app/Services/InicioDelProyecto.php` hasta pasar las pruebas de servicio de T001.
- [x] T006 Implementar `app/Services/PlanificacionDelProyecto.php` hasta pasar las pruebas de servicio de T002 y T003.

## Fase 3: Validación, controladores, rutas y vistas

- [x] T007 Crear Form Requests en `app/Http/Requests/Inicio/` y `app/Http/Requests/Planificacion/`.
- [x] T008 Implementar `InicioDelProyectoController`, `PlanificacionDelProyectoController` y registrar rutas en `routes/web.php`.
- [x] T009 Crear `resources/views/proyectos/inicio.blade.php`, `resources/views/proyectos/planificacion.blade.php` y enlazarlas en `resources/views/proyectos/show.blade.php` usando componentes de la spec 017.

## Fase 4: Verificación y cierre

- [x] T010 Ejecutar Pint, Larastan (nivel 6), Pest con cobertura (≥ 80 % en Services y Policies) y `npm run build` en verde.
- [x] T011 Actualizar `plan.md` (sección 10) y `CLAUDE.md`, marcar tareas y preparar el PR.
