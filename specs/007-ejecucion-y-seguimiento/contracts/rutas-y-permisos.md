# Contrato: rutas y permisos (spec 007)

Todas las rutas van con sesión de un usuario activo (`auth` y `activo`) y autorizan con `ProyectoPolicy` (ADR-003):
- **`view`**: el gerente asignado, el equipo y el Superadmin;
- **`update`**: solo el gerente asignado, con el proyecto sin archivar;
- **`aprobar`**: un Aprobador del proyecto que no sea el gerente, con el proyecto sin archivar.

Se responde así:
- **403:** quien no tiene el permiso.
- **404:** un registro de otro proyecto en la dirección.
- **Error de validación:** una acción fuera de la Ejecución o del Seguimiento y control. Vuelve a la pantalla con el mensaje.

## Pantallas

| Método y ruta | Nombre | Permiso | Qué muestra |
|---|---|---|---|
| `GET /proyectos/{proyecto}/ejecucion` | `proyectos.ejecucion` | `view` | Tablero de tareas (por hacer, en curso, hecha) con horas y costo real; entregables con su conformidad; incidentes |
| `GET /proyectos/{proyecto}/seguimiento` | `proyectos.seguimiento` | `view` | Último corte con CPI y SPI en semáforo e historial; solicitudes de cambio; versiones de cada línea base; riesgos |

Los formularios y los botones de cambio solo aparecen a quien puede usarlos: `update` para el gerente y `aprobar` para el Aprobador.

## Acciones

| Método y ruta | Nombre | Permiso | Campos |
|---|---|---|---|
| `POST /proyectos/{proyecto}/tareas` | `proyectos.tareas.store` | `update` | `titulo`, `responsable_id`?, `fecha_inicio`?, `fecha_fin`? |
| `POST /proyectos/{proyecto}/tareas/{tarea}/mover` | `proyectos.tareas.mover` | `update` | `estado` (`EstadoTarea`), `avance`? (0–100, para «en curso») |
| `POST /proyectos/{proyecto}/tareas/{tarea}/horas` | `proyectos.tareas.horas` | `update` | `fecha`, `horas`, `costo` |
| `POST /proyectos/{proyecto}/entregables` | `proyectos.entregables.store` | `update` | `nombre` |
| `POST /proyectos/{proyecto}/entregables/{entregable}/presentar` | `proyectos.entregables.presentar` | `update` | — |
| `POST /proyectos/{proyecto}/entregables/{entregable}/conformidad` | `proyectos.entregables.conformidad` | `update` | `aceptado` (booleano), `comentario`?, `motivo` (obligatorio si se rechaza) |
| `POST /proyectos/{proyecto}/incidentes` | `proyectos.incidentes.store` | `update` | `descripcion`, `prioridad` (`PrioridadIncidente`), `responsable`? |
| `POST /proyectos/{proyecto}/incidentes/{incidente}/resolver` | `proyectos.incidentes.resolver` | `update` | `resolucion` |
| `POST /proyectos/{proyecto}/riesgos/{riesgo}/estado` | `proyectos.riesgos.estado` | `update` | `estado` (`EstadoRiesgo`) |
| `POST /proyectos/{proyecto}/cortes` | `proyectos.cortes.store` | `update` | — |
| `POST /proyectos/{proyecto}/cambios` | `proyectos.cambios.store` | `update` | `tipo_linea_base`, `descripcion`, `justificacion`, `analisis_impacto`, `contenido` (texto, research R4) |
| `POST /proyectos/{proyecto}/cambios/{solicitud}/aprobar` | `proyectos.cambios.aprobar` | `aprobar` | — |
| `POST /proyectos/{proyecto}/cambios/{solicitud}/rechazar` | `proyectos.cambios.rechazar` | `aprobar` | `motivo` |

Después de cada acción se vuelve a la pantalla de la que viene con un mensaje `exito`: a Ejecución desde tareas, horas, entregables e incidentes, y a Seguimiento y control desde riesgos, cortes y cambios.

## Validación

- Textos de una línea: hasta 200 caracteres.
- Textos largos (descripción del incidente, justificación, análisis, resolución, comentario y motivo): hasta 2000.
- `contenido`: hasta 10 000.

| Campo | Regla |
|---|---|
| `fecha_fin` | igual o posterior a `fecha_inicio` |
| `responsable_id` | un usuario activo del equipo o el gerente (FR-003) |
| `fecha` de las horas | hoy o antes |
| `horas` | mayor que 0 y hasta 24 |
| `costo` | 0 o más |
| `contenido` | al menos una línea válida para su tipo (spec FR-008); el error dice qué línea falla |
