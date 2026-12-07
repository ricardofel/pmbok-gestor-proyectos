# Tareas: Portafolio de proyectos y motor de fases

**Entrada**: documentos de `specs/003-portafolio-y-fases/`
**Pruebas**: obligatorias y antes del código (constitución, principio III).

Formato: `- [ ] T000 [P] [Hn] Descripción con ruta`. `[P]` = se puede hacer en paralelo; `[Hn]` = historia de la spec.

## Fase 1: Preparación

- [x] T001 Enumerados `Fase` (orden, `siguiente()`, etiqueta), `DominioDesempeno` y `EstadoProyecto` en `app/Enums/`, y acciones nuevas de `AccionAuditoria` (data-model.md, «Bitácora»)
- [x] T002 Migración `database/migrations/2026_12_07_000002_crear_fases_y_plantillas.php`: índices `fase_actual` y `estado` en `proyectos`, colección `plantillas_fase` con `fase` único y la lista por defecto (data-model.md, `PlantillaFase.entregables`)

## Fase 2: Base (bloquea todas las historias)

- [x] T003 Pruebas de los enumerados y de la estructura de fases del proyecto en `tests/Unit/FasesTest.php`
- [x] T004 `Proyecto` ampliado en `app/Models/Proyecto.php`: casts de `fase_actual` y `estado` (data-model.md, `Proyecto.fase_actual` y `Proyecto.estado`); acceso a la fase actual y a sus pendientes; `estaArchivado()`; `PlantillaFase` en `app/Models/PlantillaFase.php`
- [x] T005 `ProyectoFactory` con fases y estados `enFase()`, `conEntregables()` y `pendienteDeAprobacion()` en `database/factories/ProyectoFactory.php`; helpers de pruebas en `tests/Pest.php`
- [x] T006 Pruebas de la matriz ampliada (`viewAny`, `create`, `administrar`, `update` en archivado y Gate `configurar-fases`) en `tests/Feature/Policies/ProyectoPolicyTest.php`
- [x] T007 `ProyectoPolicy` ampliada y Gate `configurar-fases` en `app/Providers/AppServiceProvider.php` (contracts/rutas-y-permisos.md)

## Fase 3: Historia 1, registrar y portafolio (P1)

- [x] T008 [H1] Pruebas del servicio en `tests/Feature/Proyectos/PortafolioTest.php`: alta en Inicio con la plantilla, cambio de nombre y de gerente con bitácora, gerente que ya es miembro, listado por papel y filtros
- [x] T009 [H1] Pruebas de pantallas en `tests/Feature/Proyectos/PantallasPortafolioTest.php`: portafolio, alta, edición, 403 y validación
- [x] T010 [H1] `App\Services\Portafolio` (`registrar`, `actualizar`, `consultar`) y `App\Services\Fases::iniciar` en `app/Services/`
- [x] T011 [H1] `GuardarProyectoRequest` y `FiltrarPortafolioRequest` (data-model.md, `Proyecto.nombre` y `Proyecto.gerente_id`), `ProyectoController` (index, create, store, edit, update) y vistas `proyectos/{index,create,edit,_formulario}.blade.php`
- [x] T012 [H1] Rutas en `routes/web.php` y enlace al portafolio en `resources/views/inicio.blade.php`

## Fase 4: Historia 2, avance de fase (P1)

- [x] T013 [H2] Pruebas del servicio en `tests/Feature/Fases/AvanceDeFaseTest.php`: marcar entregables, proponer con pendientes o sin Aprobador, aprobar (fase siguiente con plantilla), rechazar, Cierre archiva, doble decisión, bloqueo mientras espera y en archivado
- [x] T014 [H2] Pruebas de pantallas en `tests/Feature/Fases/PantallasAvanceTest.php`: ficha con fases y pendientes, botones por papel, 403
- [x] T015 [H2] `App\Services\Fases` (`marcarEntregable`, `entregablesPendientes`, `proponerAvance`, `aprobarAvance`, `rechazarAvance`) con la actualización condicional (research R4) y la bitácora (data-model.md, `AprobacionFase.comentario`)
- [x] T016 [H2] `DecidirAvanceRequest`, `AvanceDeFaseController`, `EntregableController`, ficha `proyectos/show.blade.php` y `proyectos/_fases.blade.php`, y rutas

## Fase 5: Historia 3, equipo (P1)

- [x] T017 [H3] Pruebas en `tests/Feature/Equipo/EquipoDelProyectoTest.php`: añadir, cambiar papel, quitar, validaciones de FR-016, 403 y 404 de una membresía ajena
- [x] T018 [H3] `App\Services\EquipoDelProyecto`, `GuardarMembresiaRequest`, `MembresiaController`, `proyectos/_equipo.blade.php` y rutas con *binding* con ámbito

## Fase 6: Historia 4, configuración de fases (P2)

- [x] T019 [H4] Pruebas en `tests/Feature/Configuracion/PlantillasDeFaseTest.php`: añadir y quitar, nombre repetido, dominios obligatorios, sin efecto en fases ya empezadas, 403
- [x] T020 [H4] `App\Services\PlantillasDeFase`, `GuardarEntregablePlantillaRequest`, `PlantillaFaseController`, `configuracion/fases.blade.php` y rutas (data-model.md, `PlantillaFase.entregables`)

## Fase 7: Cierre

- [x] T021 Bitácora: mostrar los papeles de membresía y las fases con su etiqueta en `resources/views/auditoria/_valores.blade.php`
- [x] T022 Pint, Larastan y Pest con cobertura ≥ 80 % en Services y Policies
- [x] T023 Recorrer `quickstart.md` contra la aplicación en marcha
- [x] T024 `README.md`, `CLAUDE.md` y sección 10 de `plan.md` (CU-05, 07 a 12, 39 y `svc-fases`)

## Dependencias

Fase 1 → Fase 2 → H1 → (H2, H3 y H4 en cualquier orden) → Cierre. H2 necesita un Aprobador en las pruebas, pero lo crea con la factoría, sin esperar a H3.
