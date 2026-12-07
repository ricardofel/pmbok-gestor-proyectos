# Tareas: Fase de Cierre (spec 009)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md) · **Pruebas primero** (constitución, principio IV).

## Fase 1: Pruebas primero (en rojo)

- [x] T001 Pruebas de servicio y pantallas de Cierre (`tests/Feature/Fases/CierreDelProyectoTest.php`): precondiciones (entregables sin aceptar y cambios pendientes bloquean conformidad y cierre), lecciones aprendidas (alta, baja, consulta de lecciones de otros proyectos), informe final frente a líneas base y EVM, propuesta y aprobación de cierre que archiva en solo lectura (403 tras archivar, sigue visible en portafolio) y permisos (403/404).

## Fase 2: Servicio, validación, controlador y vista

- [x] T002 Implementar `app/Services/CierreDelProyecto.php`.
- [x] T003 Crear Form Requests en `app/Http/Requests/Cierre/` (`GuardarLeccionRequest`, `GuardarInformeFinalRequest`).
- [x] T004 Implementar `app/Http/Controllers/CierreDelProyectoController.php` y rutas en `routes/web.php`.
- [x] T005 Crear `resources/views/proyectos/cierre.blade.php` y enlazar en `resources/views/proyectos/show.blade.php` usando componentes de la spec 017.

## Fase 3: Verificación y cierre

- [x] T006 Ejecutar Pint, Larastan, `npm run build` y Pest con cobertura (≥ 80 % en Services y Policies) en verde.
- [x] T007 Actualizar `plan.md` (sección 10) y `CLAUDE.md`, marcar tareas y abrir el PR.
