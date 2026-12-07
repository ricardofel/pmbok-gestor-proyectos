# Plan de implementación: Portafolio de proyectos y motor de fases

**Rama**: `feat/003-portafolio-y-fases` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

## Resumen

El Superadmin registra proyectos, asigna el gerente y configura los entregables obligatorios de cada fase; el gerente arma el equipo (Aprobadores y Miembros), completa los entregables y propone el avance; el Aprobador decide. Un servicio de fases (`svc-fases`) concentra las reglas de RQ-03 para que las specs 004 a 009 las reutilicen. Las fases, sus entregables y sus decisiones van embebidos en el documento del proyecto (ADR-002).

## Contexto técnico

- **Lenguaje y versión**: PHP 8.4, Laravel 13 (base de la spec 001).
- **Dependencias principales**: `mongodb/laravel-mongodb` 5.12. Ningún paquete nuevo.
- **Almacenamiento**: MongoDB 8.0. Colección `proyectos` ampliada (fases embebidas) y colección nueva `plantillas_fase` (research R2). Membresías en `membresias` (spec 002).
- **Pruebas**: Pest, test-first, con el trait `VaciaLaBaseDeDatos`; cobertura ≥ 80 % en Services y Policies.
- **Plataforma**: Docker Compose de la spec 001.
- **Tipo de proyecto**: aplicación web MVC con vistas Blade (estilo mínimo propio hasta la spec 017).
- **Rendimiento**: portafolio paginado (25) con índices `gerente_id`, `fase_actual` y `estado`; la ficha del proyecto se lee en una consulta más las membresías.
- **Restricciones**: sin transacciones (MongoDB sin replica set, P-09). La doble decisión se evita con una actualización condicional (research R4).
- **Escala**: el portafolio de la demo (5 proyectos); diseñado para cientos.

## Comprobación de la constitución

| Principio | Cumplimiento |
|---|---|
| I. Arquitectura como fuente de verdad | Sigue ADR-002, ADR-003 y ADR-004. La colección `plantillas_fase` es configuración de CU-05 que el JSON no detalla (research R2); no cambia los diagramas. |
| II. MVC con capas | Controladores delgados; reglas en `App\Services\Fases`, `Portafolio`, `EquipoDelProyecto` y `PlantillasDeFase`; autorización en `ProyectoPolicy`. |
| III. Test-first | Cada historia empieza por sus pruebas (tasks.md). |
| IV. Aislamiento y trazabilidad | Portafolio filtrado por acceso; cada cambio pasa por `Auditoria::registrar`. |
| V. Calidad | Pint, Larastan nivel 6 y Pest en verde. |

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/003-portafolio-y-fases/
├── spec.md, plan.md, research.md, data-model.md, quickstart.md, tasks.md
├── contracts/rutas-y-permisos.md
└── checklists/requirements.md
```

### Código fuente

```text
app/
├── Enums/{Fase,DominioDesempeno,EstadoProyecto}.php   # y AccionAuditoria ampliado
├── Http/
│   ├── Controllers/{ProyectoController,AvanceDeFaseController,EntregableController,MembresiaController,PlantillaFaseController}.php
│   └── Requests/{GuardarProyectoRequest,FiltrarPortafolioRequest,DecidirAvanceRequest,GuardarMembresiaRequest,GuardarEntregablePlantillaRequest}.php
├── Models/{Proyecto,PlantillaFase}.php                # Proyecto ampliado
├── Policies/ProyectoPolicy.php                        # viewAny, create, administrar; update sin archivados
└── Services/{Fases,Portafolio,EquipoDelProyecto,PlantillasDeFase}.php
database/
├── factories/ProyectoFactory.php                      # con fases
└── migrations/2026_12_07_000002_crear_fases_y_plantillas.php
resources/views/
├── proyectos/{index,create,edit,_formulario,show,_fases,_equipo}.blade.php
└── configuracion/fases.blade.php
tests/Feature/{Proyectos,Fases,Equipo,Configuracion}/
```

## Seguimiento de la complejidad

Sin desviaciones de la constitución.
