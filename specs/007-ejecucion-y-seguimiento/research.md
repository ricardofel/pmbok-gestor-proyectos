# Research: Ejecución y Seguimiento (spec 007)

## R1. Un servicio por tema y un guardián común de la fase

- **Decisión**: la lógica va en `app/Services`, con un servicio por tema:

  | Servicio | Qué hace |
  |---|---|
  | `Tareas` | tareas y horas |
  | `EntregasAlCliente` | entregables y conformidad |
  | `IncidentesYRiesgos` | incidentes y estado de los riesgos |
  | `ValorGanado` | cálculo, cortes y semáforo |
  | `ControlDeCambios` | propuesta, aprobación y rechazo |

  Comparten `FaseDeTrabajo`, que hace dos cosas:
  - comprueba que el proyecto está en Ejecución o en Seguimiento y control y que no está archivado (FR-002);
  - marca un entregable obligatorio de la fase actual cuando procede (FR-015).
- **Por qué**: sigue la constitución, con controladores delgados y la lógica en servicios, y el ejemplo de `Fases` y `EquipoDelProyecto` de la 003. Cada servicio autoriza con `Gate::forUser()`, como `Fases`, y la ruta vuelve a autorizar con `->can()`.
- **Alternativas**: un solo servicio `Ejecucion`, que pasaría de 400 líneas.

## R2. Cómo se calculan PV, EV y AC

- **Decisión**:
  - **BAC:** `montoTotal()` de la línea base de costo vigente.
  - **PV:** BAC × (Σ días transcurridos ÷ Σ duración) de las actividades del cronograma vigente que no son hitos.
    - La duración va de inicio a fin, contando los dos días.
    - Los días transcurridos son los que van del inicio a hoy, entre 0 y la duración.
  - **EV:** BAC × la media de `avance` de las tareas ÷ 100. Sin tareas, 0.
  - **AC:** la suma de `costo` de los registros de horas con fecha hasta hoy.

  El corte se guarda con `updateOrCreate` sobre `{proyecto_id, fecha_corte}`, así que hay como mucho uno por día.
- **Por qué**:
  - Es el valor planificado lineal de cada actividad, el más habitual cuando no hay una curva de gasto por actividad.
  - La media simple del avance es el «porcentaje completado» que propone la ficha 008, sin pesos que el gerente no ha definido.
  - Un corte de otro día no se podría rehacer, porque el avance de las tareas no guarda historial.
- **Alternativas**:
  - EV ponderado por el costo de cada tarea. Las tareas no tienen costo planificado en el modelo de la 020.
  - PV por semanas. Da más trabajo y no mejora la demo.

## R3. Semáforo de CPI y SPI

- **Decisión**: reutiliza el enumerado `Semaforo` de la 005. Los umbrales van en `config/indicadores.php`, en `indices_de_desempeno`, con `amarillo` 0,95 y `rojo` 0,90: un índice por debajo del umbral cambia de color. Un índice nulo no tiene semáforo y se muestra «sin datos».
- **Por qué**: hay un solo sitio para los umbrales del CMI, que la 010 hará configurables. 0,95 y 0,90 son los cortes más usados para el CPI y el SPI.
- **Alternativas**: el mismo método `Indicadores::semaforo()`. Ese mide hacia arriba (más días es peor) y con enteros, y aquí es al revés.

## R4. El contenido de una solicitud de cambio se escribe como texto

- **Decisión**: el formulario de cada tipo de línea base tiene un área de texto con una fila por línea y los campos separados por punto y coma. Llega relleno con la versión vigente:

  | Tipo | Formato de cada línea |
  |---|---|
  | Alcance | `nombre; tipo; prioridad` |
  | Cronograma | `nombre; AAAA-MM-DD; AAAA-MM-DD; hito` (el hito, «sí» o «no») |
  | Costo | `concepto; monto` |

  `ContenidoDeLineaBase` convierte el texto en el `snapshot` del contrato de la 020 y al revés. Un error dice en qué línea está.
- **Por qué**: funciona con teclado y sin JavaScript, cabe en una tarde y el gerente edita la versión vigente en lugar de escribirla entera.
- **Alternativas**:
  - Filas dinámicas con JavaScript: más tiempo, y hay que probar la accesibilidad.
  - JSON en el área de texto: el usuario no lo entiende.

## R5. Aprobar sin transacciones

- **Decisión**: los pasos van en este orden:
  1. Se pasa la solicitud a «aprobada» con una actualización condicional (`estado = propuesta`). Si no actualiza nada, ya estaba decidida y se avisa.
  2. Se crea la versión `max(version) + 1`, vigente.
  3. La anterior deja de ser vigente.
  4. Se guarda en la solicitud la versión que generó.

  El índice único `{proyecto_id, tipo, version}` de la 020 impide dos versiones iguales.
- **Por qué**: MongoDB sin replica set no tiene transacciones (P-09). La actualización condicional es el mismo patrón que `Fases::guardarSi()` de la 003.
- **Alternativas**: un bloqueo con un campo `bloqueado_por`, que es más complejo y no aporta nada a la demo.

## R6. Entregables obligatorios de la fase

- **Decisión**: `FaseDeTrabajo::completar()` llama a `Fases::marcarEntregable()` solo si el proyecto está en curso y la fase actual tiene esa clave. Si no, no hace nada.

  | Clave | Se marca con |
  |---|---|
  | `registro-de-horas-y-costos` | el primer registro de horas |
  | `entregables-presentados-al-cliente` | la primera presentación |
  | `corte-de-valor-ganado` | el primer corte |
  | `solicitudes-de-cambio-resueltas` | una decisión que no deja ninguna solicitud pendiente |

  Son las claves de las plantillas por defecto de la 003.
- **Por qué**: el trabajo del gerente no debe fallar porque el Superadmin cambió la plantilla o porque el avance espera una aprobación.
- **Alternativas**: capturar la excepción de `marcarEntregable()`, que escondería otros errores.

## R7. Dos pantallas por proyecto

- **Decisión**: hay dos pantallas, con los componentes de la 017 (`x-layout`, `x-tarjeta`, `x-tabla`, `x-campo`, `x-boton`, `x-semaforo`, `x-insignia` y `x-dialogo-confirmacion`):

  | Pantalla | Ruta | Contenido |
  |---|---|---|
  | **Ejecución** | `/proyectos/{proyecto}/ejecucion` | tablero de tareas con horas, entregables e incidentes |
  | **Seguimiento y control** | `/proyectos/{proyecto}/seguimiento` | valor ganado, solicitudes de cambio, versiones de las líneas base y riesgos |

  Se llega desde la ficha del proyecto, con dos botones. Cada pantalla se abre en cualquier fase, y si el proyecto no está en Ejecución ni en Seguimiento y control, avisa de que es solo de consulta.
- **Por qué**: siguen los pasos 5 y 6 del guion y los dominios del PMBOK 7 (trabajo del proyecto y entrega; medición e incertidumbre).
- **Alternativas**: una pantalla por entidad, que hace más rutas y más clics en la demo.

## R8. Bitácora

- **Decisión**: hay 13 acciones nuevas en `AccionAuditoria`:

  | Tema | Acciones |
  |---|---|
  | Tareas y horas | alta de tarea, movimiento de tarea, registro de horas |
  | Entregables | alta, presentación y conformidad del entregable |
  | Incidentes y riesgos | alta y resolución del incidente, cambio de estado del riesgo |
  | Valor ganado | corte |
  | Cambios | propuesta, aprobación y rechazo de la solicitud |

  La entidad de cada registro es el nombre de su colección en singular: `tarea`, `registro_horas`, `entregable`, `incidente`, `riesgo`, `corte_evm` y `solicitud_cambio`.
- **Por qué**: cubre la trazabilidad de la constitución (principio III) y FR-014. Es el mismo formato que las acciones de la 003.
