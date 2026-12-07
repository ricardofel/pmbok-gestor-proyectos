# Plan técnico: Fase de Cierre (spec 009)

**Spec**: [spec.md](spec.md) · **Rama**: `feat/009-fase-cierre`

## Constitución

- **I. PMBOK 7:** conecta los entregables de Cierre (`conformidad-del-cliente`, `lecciones-aprendidas`, `informe-final`) e integra aceptación formal, lecciones, informe frente a líneas base/EVM y archivo.
- **II. Aislamiento:** toda ruta pasa por `ProyectoPolicy` (`view`, `update`, `aprobar`) y valida pertenencia de `{leccion}` al `{proyecto}` (404 si es de otro).
- **III. Trazabilidad:** todas las operaciones registran en `Auditoria` (`Alta`, `Edicion`, `Baja`, y el motor `Fases` registra `PropuestaAvance` / `AprobacionAvance`).
- **IV. Test-first:** pruebas Pest escritas antes del código, cobertura ≥ 80 % en `app/Services/` y `app/Policies/`.
- **VI y VII. Base visual y MVC:** controlador delgado `CierreDelProyectoController`, Form Requests en `app/Http/Requests/Cierre/`, servicio `App\Services\CierreDelProyecto`, vista `resources/views/proyectos/cierre.blade.php` con componentes de la spec 017.

## Artefactos

- **Servicio:** `app/Services/CierreDelProyecto.php` (`resumenFrenteALineaBase`, `verificarPrecondiciones`, `confirmarConformidad`, `registrarLeccion`, `quitarLeccion`, `guardarInformeFinal`, `proponerCierre`, `aprobarCierre`).
- **Form Requests:** `app/Http/Requests/Cierre/` (`GuardarLeccionRequest`, `GuardarInformeFinalRequest`).
- **Controlador y rutas:** `app/Http/Controllers/CierreDelProyectoController.php` y rutas `/proyectos/{proyecto}/cierre*` en `routes/web.php`.
- **Vista:** `resources/views/proyectos/cierre.blade.php` y enlace desde `resources/views/proyectos/show.blade.php`.
- **Documentación:** actualizar `plan.md` (sección 10) y `CLAUDE.md`.
