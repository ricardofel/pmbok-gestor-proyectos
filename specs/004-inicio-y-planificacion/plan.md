# Plan técnico: Fase de Inicio y Planificación (spec 004)

**Spec**: [spec.md](spec.md) · **Rama**: `feat/004-inicio-y-planificacion`

## Constitución

- **I. PMBOK 7:** conecta los entregables reales de Inicio (`acta-de-constitucion`, `registro-de-interesados`) y Planificación (`plan-del-proyecto`, `registro-de-riesgos`, `matriz-raci`, `lineas-base-aprobadas`).
- **II. Aislamiento:** toda ruta usa `ProyectoPolicy` (`view`, `update`, `aprobar`) y valida pertenencia de `{riesgo}` al `{proyecto}` (404 si es de otro).
- **III. Trazabilidad:** registra en `Auditoria` con nuevas acciones en `AccionAuditoria` (`AprobacionActa`, `PropuestaLineaBase`, `AprobacionLineaBase`) además de `Alta`/`Edicion`/`Baja`; las líneas base aprobadas quedan inmutables frente a edición directa.
- **IV. Test-first:** pruebas Pest unitarias/feature escritas antes del código de implementación, con cobertura ≥ 80 % en `app/Services/` y `app/Policies/`.
- **VI y VII. Base visual y MVC:** controladores delgados, Form Requests para validación, lógica de negocio en `App\Services\InicioDelProyecto` y `App\Services\PlanificacionDelProyecto`, vistas con componentes de la 017.

## Arquitectura y artefactos

- **Enumerado:** ampliar `app/Enums/AccionAuditoria.php` con `AprobacionActa`, `PropuestaLineaBase`, `AprobacionLineaBase`.
- **Servicios:**
  - `app/Services/InicioDelProyecto.php`: gestión del acta (`guardarActa`, `aprobarActa`) e interesados (`agregarInteresado`, `actualizarInteresado`, `quitarInteresado`).
  - `app/Services/PlanificacionDelProyecto.php`: gestión del plan (`guardarPlan`), RACI (`agregarRaci`, `quitarRaci`), riesgos (`registrarRiesgo`, `actualizarRiesgo`, `quitarRiesgo`) y líneas base iniciales (`guardarLineaBase`, `agregarElementoAlcance`, `quitarElementoAlcance`, `agregarActividadCronograma`, `quitarActividadCronograma`, `agregarPartidaCosto`, `quitarPartidaCosto`, `aprobarLineaBase`, `aprobarTodasLasLineasBase`).
- **Form Requests:** `app/Http/Requests/Inicio/` (`GuardarActaRequest`, `AprobarActaRequest`, `GuardarInteresadoRequest`) y `app/Http/Requests/Planificacion/` (`GuardarPlanRequest`, `GuardarRaciRequest`, `GuardarRiesgoRequest`, `GuardarElementoAlcanceRequest`, `GuardarActividadCronogramaRequest`, `GuardarPartidaCostoRequest`).
- **Controladores:** `app/Http/Controllers/InicioDelProyectoController.php` y `app/Http/Controllers/PlanificacionDelProyectoController.php`.
- **Vistas Blade:**
  - `resources/views/proyectos/inicio.blade.php` (acta, aprobación por el sponsor/aprobador, interesados y matriz poder/interés 2×2).
  - `resources/views/proyectos/planificacion.blade.php` (plan, RACI, riesgos con severidad, EDT, cronograma en tabla, presupuesto por partidas con BAC y aprobación de líneas base).
  - Enlaces directos desde `resources/views/proyectos/show.blade.php`.
- **Documentación:** actualizar sección 10 de `plan.md` y estado de `CLAUDE.md`.
