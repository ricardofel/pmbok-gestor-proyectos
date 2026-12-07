# Modelo de datos: Portafolio de proyectos y motor de fases

## Colección `proyectos` (ampliada)

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre` | string | Obligatorio, 1 a 120 caracteres. |
| `gerente_id` | string | Usuario activo con rol `administrador`. Nunca un Superadmin. |
| `fase_actual` | `Fase` | `inicio`, `planificacion`, `ejecucion`, `seguimiento_y_control` o `cierre`. Índice. |
| `version` | `int` | Contador de cambios del motor de fases; condición de cada actualización (research R4). Falta en los proyectos sin cambios de fase. |
| `estado` | `EstadoProyecto` | `en_curso`, `pendiente_aprobacion` o `archivado`. Índice. |
| `fases` | lista de 5 `FaseProyecto` | En orden y siempre las 5. |

### `FaseProyecto` (embebida)

| Campo | Tipo | Reglas |
|---|---|---|
| `fase` | `Fase` | Una por elemento, en orden. |
| `fecha_inicio` | string ISO 8601 o null | Null hasta que la fase empieza. |
| `completada` | bool | Pasa a true al aprobar su avance. |
| `entregables` | lista de `EntregableObligatorio` | Se copia de la plantilla de la fase cuando la fase empieza. |
| `propuesta` | `{fecha, usuario_id, comentario}` o null | Existe solo mientras el estado es `pendiente_aprobacion`. |
| `aprobaciones` | lista de `AprobacionFase` | Las decisiones, en orden. |

### `EntregableObligatorio` (embebido)

| Campo | Tipo | Reglas |
|---|---|---|
| `clave` | string | El *slug* del nombre, único dentro de la fase. |
| `nombre` | string | 1 a 120 caracteres. |
| `dominios` | lista de `DominioDesempeno` | Al menos uno. |
| `completado` | bool | Lo marca el gerente, o el servicio de una spec de fase. |

### `AprobacionFase` (embebida)

| Campo | Tipo | Reglas |
|---|---|---|
| `fecha` | string ISO 8601 | Momento de la decisión. |
| `usuario_id` | string | El Aprobador que decide. |
| `comentario` | string | Obligatorio, de 1 a 1000 caracteres. |
| `aprobada` | bool | `true` si aprueba y `false` si rechaza. |

## Colección `plantillas_fase` (nueva)

| Campo | Tipo | Reglas |
|---|---|---|
| `fase` | `Fase` | Índice único. |
| `entregables` | lista de `{clave, nombre, dominios}` | Mismas reglas que `EntregableObligatorio`, sin `completado`. |

Lista por defecto (migración):

| Fase | Entregables (dominios) |
|---|---|
| Inicio | Acta de constitución (enfoque y ciclo de vida); Registro de interesados (interesados) |
| Planificación | Plan del proyecto (planificación); Registro de riesgos (incertidumbre); Matriz RACI (equipo); Líneas base aprobadas (planificación, medición) |
| Ejecución | Entregables presentados al cliente (entrega); Registro de horas y costos (trabajo del proyecto) |
| Seguimiento y control | Corte de valor ganado (medición); Solicitudes de cambio resueltas (trabajo del proyecto) |
| Cierre | Conformidad del cliente (entrega); Lecciones aprendidas (equipo); Informe final (medición) |

## Transiciones (diagrama de estados «Ciclo de vida de Proyecto»)

| De | Evento | Guarda | A |
|---|---|---|---|
| en curso, fase F | proponer (gerente) | 0 entregables pendientes y ≥ 1 Aprobador activo | esperando aprobación, fase F |
| esperando aprobación, fase F | aprobar (Aprobador) | 0 pendientes y F ≠ Cierre | en curso, fase F+1 (empieza) |
| esperando aprobación, Cierre | aprobar (Aprobador) | 0 pendientes | archivado |
| esperando aprobación, fase F | rechazar (Aprobador) | — | en curso, fase F |

## Bitácora (acciones nuevas de `AccionAuditoria`)

| Acción | Entidad | Valor anterior → nuevo |
|---|---|---|
| `alta` | `proyecto` | — → `{nombre, gerente_id, fase_actual, estado}` |
| `edicion` | `proyecto` | `{nombre}` → `{nombre}` |
| `asignacion_gerente` | `proyecto` | `{gerente_id}` → `{gerente_id}` |
| `entregable_completado` y `entregable_pendiente` | `proyecto` | `{fase, entregable, completado}` |
| `propuesta_avance` | `proyecto` | `{fase_actual, estado}` → `{estado, comentario}` |
| `aprobacion_avance` | `proyecto` | `{fase_actual, estado}` → `{fase_actual, estado, comentario}` |
| `rechazo_avance` | `proyecto` | `{estado}` → `{estado, comentario}` |
| `alta`, `cambio_rol` y `baja` | `membresia` | `{proyecto_id, usuario_id, rol}` |
| `edicion` | `plantilla_fase` | `{fase, entregables}` antes y después |
