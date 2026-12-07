# Decisiones arquitectónicas - Gestor de proyectos de software PMBOK

Documento de entrada para la documentación 4+1 (`docs/arquitectura.json` y diagramas draw.io). Todo sale de los documentos del repositorio o de las **decisiones del equipo** registradas el 2026-12-03 (código `DE-xx`, sección f.1). Lo que no se puede sustentar se marca **PENDIENTE** o **SUPUESTO**. Ningún pendiente abierto aparece como elemento de un diagrama.

**Fuentes y forma de citarlas**

| Código | Fuente |
|---|---|
| `P§n` | [`prompt.md`](../prompt.md), sección *n* (enunciado del docente) |
| `R§n` | [`plan.md`](../plan.md), sección *n* (roadmap SDD / Spec Kit) |
| `R-NNN` | [`plan.md`](../plan.md) §4, spec *NNN* |
| `C-n` | [`plan.md`](../plan.md) §2.1, principio *n* de la constitución |
| `MD` | [`CLAUDE.md`](../CLAUDE.md) |
| `DE-xx` | Decisión del equipo (sección f.1) |

> Estado del repositorio al redactar: no hay código fuente ni README; las specs existen solo como prompts en `plan.md`. Los diagramas describen la **arquitectura objetivo completa**. En el detalle de cada componente o nodo se marca lo que queda **fuera de los 3 días** de implementación (`DE-09`).

---

## a) Contexto y objetivos

**Contexto.** Proyecto académico (UTPL, materia de Arquitectura de Software) `MD`. El docente entrega el enunciado (`prompt.md`) y una hoja de ruta de 12 specs para construirlo con Spec-Driven Development usando GitHub Spec Kit (`plan.md`). El docente exige UML en vistas 4+1 con notación BCE en las secuencias (`DE-10`).

**Objetivos del sistema** (`P§1`):

1. Gestionar varios proyectos de desarrollo de software siguiendo la **7.ª edición del PMBOK** (12 principios, 8 dominios de desempeño) `P§1`, `MD`.
2. Guiar a cada gerente por el ciclo de vida completo (Inicio → Planificación → Ejecución → Seguimiento y control → Cierre), con avance de fase controlado `P§3`.
3. Dar a la PMO una visión consolidada del portafolio mediante cuadros de mando integrales (CMI, Balanced Scorecard) `P§4`.

**Objetivos de ingeniería** (`P§6`, `P§7`, `R§1`): calidad continua verificada en cada Pull Request (análisis estático, tests, SonarQube, métricas de Prometheus y panel de Grafana) y desarrollo incremental guiado por especificaciones.

---

## b) Requisitos que condicionan la arquitectura

### Restricciones (impuestas, no negociables)

| Id | Restricción | Fuente |
|---|---|---|
| RS-01 | Backend en Laravel (última versión estable) con arquitectura **MVC**: Controllers delgados, Policies (autorización), Form Requests (validación), Services (lógica de negocio: EVM y KPIs) | `P§6`, `C-7` |
| RS-02 | Frontend con vistas Blade y Tailwind CSS; gráficas del CMI con una librería de gráficos en JavaScript | `P§6` |
| RS-03 | Base de datos **MongoDB** con el paquete oficial `mongodb/laravel-mongodb`; documentar qué se embebe, qué se referencia y los índices | `P§6` |
| RS-04 | Tests con PHPUnit o Pest; cobertura ≥ 80 % en lógica de negocio y Policies | `P§6`, `C-4` |
| RS-05 | Docker Compose para levantar localmente app, MongoDB, SonarQube, Prometheus y Grafana | `P§6` |
| RS-06 | CI/CD en GitHub Actions con el orden fijado en `P§7` | `P§7` |
| RS-07 | Marco PMBOK 7.ª edición (no estructurar por los 49 procesos de la 6.ª) | `MD`, `C-1` |
| RS-08 | No añadir dependencias ni capas sin justificarlas en el plan | `C-7` |
| RS-09 | Método de desarrollo: SDD con Spec Kit (`specify → clarify → plan → checklist → tasks → analyze → implement`) | `R§1` |
| RS-10 | Herramientas gratuitas, sin servicios adicionales en la nube (GitHub y GitHub Actions se mantienen porque los exige `P§7`) | `DE-05` |

### Requisitos de calidad arquitectónicamente significativos

| Id | Atributo | Requisito | Fuente |
|---|---|---|---|
| RQ-01 | Seguridad (aislamiento) | Un gerente no puede ver ni modificar proyectos no asignados; cada consulta y acción se autoriza **por proyecto**, cubierto por tests | `P§2`, `P§8`, `C-2` |
| RQ-02 | Trazabilidad | Toda acción relevante en bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo), incluido quién aprobó y cuándo | `P§2`, `C-3`, `DE-01` |
| RQ-03 | Integridad del proceso | No se avanza de fase sin entregables obligatorios y aprobación registrada (fecha, responsable, comentario) | `P§3`, `P§8`, `R-003` |
| RQ-04 | Integridad de datos | Las líneas base solo cambian mediante solicitudes de cambio aprobadas, que generan una nueva versión y conservan el historial | `P§3`, `R-006`, `R-008`, `C-3` |
| RQ-05 | Corrección | KPIs y EVM calculados correctamente, probados con casos numéricos conocidos | `P§8`, `C-4` |
| RQ-06 | Testabilidad | Cobertura ≥ 80 % en Services y Policies; test-first (TDD) | `P§6`, `C-4`, `R§1` |
| RQ-07 | Calidad continua | Quality Gate de SonarQube bloquea el merge; comentario automático obligatorio en cada PR | `P§7`, `P§8` |
| RQ-08 | Observabilidad | Latencia p95, tasa de errores, peticiones por segundo y memoria con Prometheus; panel de Grafana; alertas básicas en producción | `P§7`, `R-011` |
| RQ-09 | Usabilidad / accesibilidad | 10 heurísticas de Nielsen, WCAG 2.2 AA, responsive (escritorio y tableta), interfaz en español, navegación guiada por fases | `P§5`, `C-6` |
| RQ-10 | Portabilidad / reproducibilidad | Entorno levantado con un solo comando; el mismo Docker Compose en local, CI y entorno objetivo | `P§6`, `R-001`, `DE-05`, `DE-06` |
| RQ-11 | Inmutabilidad del cierre | Proyecto cerrado archivado en solo lectura, pero consultable y contado en el CMI | `P§3`, `R-009` |
| RQ-12 | Interoperabilidad | Exportación del CMI a PDF y Excel con los mismos datos que en pantalla | `P§4`, `R-010` |
| RQ-13 | Configurabilidad | Plantillas, umbrales de KPI, catálogos y entregables obligatorios por fase configurables por el Superadmin | `P§2`, `R-003`, `R-010` |

### Restricción de proyecto (de la conversación)

- Trabajo para **3 personas en unos 3 días**: solución profesional, sin complejidad innecesaria. Se diagrama la arquitectura objetivo y se marca lo que queda fuera (`DE-09`, `S-11`).

---

## c) Interesados y preocupaciones (TOGAF, fase A - Visión de arquitectura)

Por la escala (proyecto académico pequeño) se aplica el **ciclo mínimo** del ADM: Visión (A) → forma de la solución (C/D) → plan (F, las specs de `plan.md`) → gobierno ligero (G, el pipeline de PR). La gestión de requisitos se hace con las specs de Spec Kit.

| Interesado | Tipo | Preocupaciones | Vistas 4+1 | Fuente |
|---|---|---|---|---|
| Docente | Evaluador / cliente académico | Cumplimiento de `prompt.md` §8-9; UML 4+1 con secuencias BCE; uso de SDD, Prometheus y Grafana | Todas | `P§8`, `P§9`, `DE-10` |
| Superadmin (líder de la PMO) | Usuario | Visión consolidada del portafolio; usuarios y roles; umbrales y catálogos; auditoría; solo lectura sobre los proyectos | +1, Lógica | `P§2`, `P§4` |
| Gerente de proyecto (rol global «Administrador») | Usuario | Gestionar sus proyectos de forma independiente; saber qué falta para avanzar; proponer pasos de fase, líneas base y cambios | +1, Lógica, Procesos | `P§2`, `P§3`, `DE-01` |
| Aprobador (rol por proyecto; el sponsor lo tiene) | Usuario | Aprobar el acta, el paso de fase, las líneas base y las solicitudes de cambio | +1, Procesos | `P§3`, `R-004`, `DE-01`, `DE-02` |
| Miembro del equipo (rol por proyecto) | Usuario | Ver el tablero y actualizar sus tareas | +1, Procesos | `R-007`, `DE-03` |
| Cliente del proyecto | Interesado externo **sin acceso** | Que su aceptación o rechazo de entregables quede registrada con evidencia | Lógica, Procesos (lo representa el gerente) | `P§3`, `R-007`, `DE-02` |
| Equipo de desarrollo (Ricardo, Erick, Daniel) | Constructores | Organización del código por capas, reparto por specs, testabilidad, feedback del pipeline | Desarrollo, Procesos | `P§6`, `P§7`, `R§1` |
| Operaciones / DevOps (el mismo equipo) | Operadores | Levantar el entorno con un comando; despliegue; monitoreo y alertas | Física, Procesos | `P§6`, `P§7`, `R-011` |
| Revisor de accesibilidad | Auditor | WCAG 2.2 AA, Nielsen | (fuera del 4+1: checklist de la spec 012) | `P§5`, `R-012` |

### Vistas del 4+1 necesarias y por qué

| Vista | Por qué (requisitos que la exigen) | Diagramas |
|---|---|---|
| **+1 Escenarios** | Hay cuatro tipos de usuario con permisos distintos (RQ-01), un flujo de fases con aprobación (RQ-03) y un pipeline con sistemas externos (RQ-07). Son la base para validar las otras cuatro vistas | Casos de uso (uno por paquete); secuencias BCE de los 8 escenarios significativos |
| **Lógica** | El dominio PMBOK es el núcleo: proyecto, fases, entregables, líneas base versionadas, EVM y KPIs. `P§6` pide el modelo de datos | Clases (divididas por paquete); estados de Proyecto, Entregable y SolicitudCambio |
| **Procesos** | Flujos con propuesta y aprobación entre responsables distintos (avance de fase, control de cambios, conformidad del cliente) y un pipeline de CI con orden obligatorio (`P§7`) | Actividades con carriles |
| **Desarrollo** | `P§6` fija capas y `C-7` prohíbe capas no justificadas; el equipo se reparte el código por specs | Componentes por capa |
| **Física** | `P§6` exige Docker Compose con 5 servicios; `P§7` exige entorno efímero por PR y despliegue | Despliegue local, de CI y del entorno objetivo |

No hay rúbrica escrita del docente; se sigue el mapeo anterior (`DE-10`).

---

## d) ADR

Las decisiones marcadas **«impuesta por el docente»** no las tomó el equipo, pero se documentan igual porque son significativas: el ADR recoge sus consecuencias y lo que obliga a hacer.

### ADR-001: Monolito web MVC en capas con Laravel

**Estado:** Aceptada (impuesta por el docente) · **Fecha:** 2026-12-03 · **Fuente:** `P§6`, `C-7`, `RS-08`

**Contexto.** Aplicación web de gestión, un solo equipo de 3 personas, pocos días. `P§6` fija Laravel MVC con Policies, Form Requests y Services; `C-7` prohíbe capas no justificadas.

| Opción | Pros | Contras |
|---|---|---|
| **A. Monolito MVC en capas (Controllers delgados + Form Requests + Policies + Services + Models)** | Un solo despliegue; convenciones de Laravel; lógica de negocio aislada y testeable | La separación depende de la disciplina del equipo |
| B. Microservicios | Despliegue y escalado independientes | Complejidad operativa desproporcionada; transacciones distribuidas; contradice `P§6` |
| C. Hexagonal / DDD estricta | Dominio independiente del framework | Capas extra que `C-7` exige justificar; se aleja del MVC pedido |

**Decisión.** Opción A. El Controller recibe y delega; el Form Request valida; la Policy autoriza; el Service ejecuta la regla de negocio; el Model persiste.

**Consecuencias.**
- (+) Services y Policies se prueban de forma unitaria, que es donde `P§6` exige cobertura ≥ 80 %.
- (+) El reparto por specs reduce los conflictos entre los tres desarrolladores.
- (−) Escala replicando el monolito completo; aceptable para el alcance.

### ADR-002: MongoDB como base documental y regla de embebido/referencia

**Estado:** Aceptada (MongoDB impuesto por el docente; regla de modelado decidida por el equipo, `DE-04`) · **Fuente:** `P§6`, `RS-03`

**Contexto.** `P§6` exige MongoDB con `mongodb/laravel-mongodb` y documentar el modelo de documentos y los índices.

| Opción | Pros | Contras |
|---|---|---|
| **A. MongoDB + `laravel-mongodb`** | Documentos flexibles para entregables heterogéneos por fase; embebido natural; paquete oficial integrado con Eloquent | Sin claves foráneas (integridad en la aplicación); transacciones multidocumento solo con replica set; algunos paquetes asumen SQL |
| B. Base relacional | Integridad referencial y transacciones nativas | Contradice `P§6`; esquemas rígidos |

**Decisión.** Opción A, con esta regla (`DE-04`):
- **Se embebe** lo acotado, que se lee junto con su padre y no tiene vida propia.
- **Se referencia** (colección propia con `proyecto_id`) lo no acotado, lo compartido o lo que se consulta por separado.

| Entidad | Decisión | Dónde | Justificación |
|---|---|---|---|
| FaseProyecto | Embebida | `proyectos.fases[]` | Exactamente 5, se leen siempre con el proyecto (indicador de progreso) |
| EntregableObligatorio | Embebido | `proyectos.fases[].entregables[]` | Lista corta por fase; solo tiene sentido dentro de su fase |
| AprobacionFase | Embebida | `proyectos.fases[].aprobacion` | Una por paso de fase; se lee con la fase. Además queda copia en auditoría (RQ-02) |
| ActaConstitucion | Embebida | `proyectos.acta` | Una por proyecto; se lee con él |
| Interesado | Embebido | `proyectos.interesados[]` | Lista acotada; se lee completa en la matriz de poder e interés |
| PlanProyecto (enfoque, plan de comunicaciones, criterios de calidad, RACI) | Embebido | `proyectos.plan` | Uno por proyecto; se edita y se lee como un bloque en Planificación |
| InformeFinal | Embebido | `proyectos.informe_final` | Uno por proyecto, se genera al cierre |
| LineaBase | Referenciada | colección `lineas_base` | No acotada: cada cambio aprobado crea una versión (ADR-005) |
| ElementoAlcance, Actividad, PartidaPresupuesto | Embebidos en la versión | `lineas_base.snapshot` | El snapshot de una versión se lee entero y es inmutable (`DE-04`) |
| Usuario | Referenciado | colección `usuarios` | Compartido entre proyectos |
| Membresia | Referenciada | colección `membresias` | Relación N:M usuario-proyecto; se consulta por usuario («mis proyectos») y por proyecto |
| Tarea | Referenciada | colección `tareas` | No acotada; se consulta por separado (Kanban, «mis tareas») |
| RegistroHoras | Referenciado | colección `registros_horas` | No acotado; se agrega para calcular el costo real (AC) |
| Incidente | Referenciado | colección `incidentes` | No acotado; KPI de incidentes abiertos en el portafolio |
| Entregable (+ EvidenciaConformidad embebida) | Referenciado | colección `entregables` | Ciclo de vida propio; KPI de entregables aceptados. Las evidencias son pocas por entregable y se leen con él |
| SolicitudCambio | Referenciada | colección `solicitudes_cambio` | No acotada; ciclo de vida propio (`DE-04`) |
| Riesgo | Referenciado | colección `riesgos` | No acotado; KPI «riesgos altos abiertos» en todo el portafolio |
| LeccionAprendida | Referenciada | colección `lecciones` | Se consulta desde otros proyectos (`R-009`) |
| CorteValorGanado | Referenciado | colección `cortes_evm` | Serie temporal no acotada (tendencia) |
| Indicador | Referenciado | colección `indicadores` | Configuración compartida por todo el portafolio |
| MedicionIndicador | Referenciada | colección `mediciones` | Serie temporal no acotada |
| RegistroAuditoria | Referenciado | colección `auditoria` | No acotado; se consulta y filtra por separado (`R-002`) |

**Índices** (salen de las consultas que piden los documentos):

| Colección | Índice | Consulta que lo justifica |
|---|---|---|
| `usuarios` | `correo` único | Inicio de sesión (`R-002`) |
| `proyectos` | `gerente_id`; `fase_actual`; `estado` | Portafolio filtrado por gerente, fase y estado (`R-003`) |
| `membresias` | `{proyecto_id, usuario_id}` único; `usuario_id` | Autorización por proyecto (RQ-01) y «mis proyectos» |
| `lineas_base` | `{proyecto_id, tipo, version}` único | Versión vigente e historial (`R-008`) |
| `tareas` | `{proyecto_id, estado}`; `responsable_id` | Tablero Kanban y tareas del miembro (`R-007`, `DE-03`) |
| `registros_horas` | `{proyecto_id, fecha}`; `tarea_id` | Costo real a una fecha de corte (`R-008`) |
| `riesgos`, `incidentes` | `{proyecto_id, estado}` | Riesgos altos e incidentes abiertos (`P§4`) |
| `entregables`, `solicitudes_cambio` | `{proyecto_id, estado}` | Cierre sin pendientes (`R-009`) y KPIs |
| `cortes_evm`, `mediciones` | `{proyecto_id, fecha}` | Tendencias (`R-010`) |
| `auditoria` | `fecha`; `usuario_id`; `{entidad, entidad_id}` | Bitácora filtrable (`R-002`) |

**Consecuencias.**
- (+) El proyecto con sus fases se lee en una sola consulta (navegación guiada por fases, `P§5`).
- (−) La integridad entre colecciones (proyecto ↔ tareas ↔ horas) se garantiza en los Services y se prueba.
- (−) Las operaciones que escriben varios documentos (aprobar un cambio + nueva versión + auditoría) necesitan transacción, o aceptar el riesgo: **PENDIENTE P-09**.
- Los comentarios: la única entidad «comentario» que piden los documentos es el comentario de una aprobación o una evidencia, que es un atributo. `DE-04` menciona «comentarios» referenciados; si más adelante se añaden comentarios libres, irán en su propia colección.

### ADR-003: Autorización por proyecto con Policies, roles globales y membresías

**Estado:** Aceptada (Policies impuestas por el docente; membresías decididas por el equipo, `DE-01`-`DE-03`) · **Fuente:** `P§2`, `P§8`, `C-2`, RQ-01

**Contexto.** El aislamiento entre proyectos es obligatorio y debe estar cubierto por tests. `P§2` y `R-002` definen **dos roles globales** (Superadmin y Administrador/gerente). El equipo decidió que el sponsor aprueba y que el equipo del proyecto entra al sistema (`DE-01`-`DE-03`).

| Opción | Pros | Contras |
|---|---|---|
| **A. Policies por proyecto + 2 roles globales + roles por proyecto mediante membresía (Aprobador, Miembro)** | Mantiene los dos roles de `P§2`; el permiso depende del proyecto, que es lo que exige RQ-01; se prueba de forma unitaria | Una consulta de membresía en cada autorización (cubierta por índice) |
| B. Más roles globales (Sponsor, Miembro) | Simple de entender | Un sponsor aprobaría en todos los proyectos; contradice el aislamiento y los «dos roles» de `R-002` |
| C. Comprobaciones manuales en cada Controller | Simple al principio | Reglas duplicadas y difíciles de probar; contradice `P§2` |

**Decisión.** Opción A. Matriz de permisos:

| Quién | Sobre un proyecto |
|---|---|
| Superadmin | Solo lectura en todos (incluido el CMI de cada proyecto, `P§4` «abrir el detalle de cada proyecto»). No aprueba (`DE-01`) |
| Gerente asignado | Gestión completa; **propone** el paso de fase, la línea base y los cambios; registra la conformidad del cliente; asigna las membresías (S-09) |
| Aprobador (membresía) | Aprueba o rechaza lo que propone el gerente (acta, paso de fase, líneas base, cambios). El sponsor tiene este rol (`DE-02`) |
| Miembro (membresía) | Ve el tablero y actualiza **sus** tareas; no aprueba (`DE-03`) |
| Cualquier otro | Acceso denegado (403) |

**Consecuencias.**
- (+) El criterio de `P§8` se verifica con tests de Policy y de integración (403).
- (+) Se puede añadir **un rol de proyecto Cliente de solo lectura** sin rediseño: es un valor más de la membresía y una regla más en la Policy (`DE-02`).
- (−) Los listados deben filtrar por gerente o membresía; las Policies no filtran colecciones solas.
- (−) Los seeders de `P§8` (1 superadmin, 3 gerentes, 5 proyectos) deben añadir aprobadores y miembros para demostrar los flujos.

### ADR-004: Motor de fases genérico con propuesta del gerente y aprobación del Aprobador

**Estado:** Propuesta · **Fuente:** `P§3`, `R-003`, `C-1`, `DE-01`, RQ-03, RQ-13

**Contexto.** Las 5 fases comparten reglas: orden estricto, entregables obligatorios configurables y aprobación con fecha, responsable y comentario. `R-003` pide un mecanismo reutilizable y dice que el gerente «solicita» el paso.

| Opción | Pros | Contras |
|---|---|---|
| **A. Motor genérico (Servicio de fases): el gerente propone, el Aprobador aprueba** | Una sola regla para las 5 fases; separación de funciones entre quien propone y quien aprueba; el indicador de progreso sale del mismo dato | Dos pasos por cada avance |
| B. Lógica de avance en cada fase | Specs independientes | Reglas duplicadas; contradice `R-003` |
| C. El gerente se aprueba a sí mismo | Un paso | Sin control independiente; el acta exige «aprobación del sponsor» (`P§3`) |

**Decisión.** Opción A. El servicio comprueba los entregables obligatorios al proponer y de nuevo al aprobar. Registra la aprobación (fecha, Aprobador, comentario) y la audita.

**Consecuencias.**
- (+) RQ-03 se prueba en un solo sitio.
- (−) Un proyecto sin Aprobador asignado no puede avanzar; la interfaz debe avisarlo (estado vacío explicativo, `P§5`).
- Retroceso de fase: **PENDIENTE P-15**.

### ADR-005: Líneas base versionadas e inmutables, modificables solo mediante solicitudes de cambio

**Estado:** Propuesta · **Fuente:** `P§3`, `R-006`, `R-008`, `C-3`, `DE-01`, RQ-04

**Contexto.** Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo. Una solicitud de cambio aprobada debe crear una nueva versión y conservar el historial. El gerente propone y el Aprobador aprueba (`DE-01`).

| Opción | Pros | Contras |
|---|---|---|
| **A. Versiones inmutables con snapshot embebido** | Historial completo; EVM contra la versión vigente; cumple `R-008` | Más documentos |
| B. Edición en sitio + auditoría | Más simple | Reconstruir una versión exige leer la auditoría; incumple «nueva versión» |

**Decisión.** Opción A. Colección `lineas_base`, un documento por tipo y versión con su snapshot (ADR-002).

**Consecuencias.**
- (+) Trazabilidad directa solicitud de cambio → versión generada.
- (−) Las vistas y el CMI deben resolver siempre la versión vigente (índice único por proyecto, tipo y versión).

### ADR-006: Bitácora de auditoría transversal

**Estado:** Propuesta · **Fuente:** `P§2`, `R-002`, `C-3`, `DE-01`, RQ-02

**Contexto.** Toda acción relevante se registra con quién, qué, cuándo, valor anterior y nuevo; también quién aprobó y cuándo (`DE-01`). Consultable y filtrable por el Superadmin.

| Opción | Pros | Contras |
|---|---|---|
| **A. Servicio de auditoría invocado desde los Services de negocio** | Registra acciones con significado («aprobar fase»), incluido el inicio de sesión | Hay que invocarlo en cada Service |
| B. Observers del modelo | No se olvida ningún guardado | Cambios técnicos sin intención de negocio; no cubre el inicio de sesión |

**Decisión.** Opción A, con la colección propia `auditoria` (ADR-002).

**Consecuencias.**
- (+) Cumple `P§8` (los cambios aprobados quedan en la auditoría).
- (−) Crece sin límite; la retención queda fuera de alcance.

### ADR-007: Interfaz Blade + Tailwind con librerías JavaScript ligeras

**Estado:** Aceptada (Blade y Tailwind impuestos por el docente; librerías por el equipo, `DE-07`) · **Fuente:** `P§5`, `P§6`, RQ-09, RQ-12

**Contexto.** `P§6` fija Blade + Tailwind y una librería de gráficos JS. `P§3` y `R-006`/`R-007` piden vistas Kanban y Gantt; `P§4`, exportación a PDF y Excel. Todo gratuito (`DE-07`).

| Opción | Pros | Contras |
|---|---|---|
| **A. Blade (SSR) + librerías JS sin framework, cargadas solo donde se usan** | Un despliegue; HTML semántico favorable a la accesibilidad; ninguna depende de React o Vue | Interactividad limitada a cada widget |
| B. SPA (React o Vue) + API | Interfaz más dinámica | Dos aplicaciones; capa API extra; contradice `P§6` y `C-7` |

**Decisión.** Opción A. En los diagramas se usan nombres funcionales y la librería va en el detalle (`DE-07`):

| Componente (nombre funcional) | Librería | Encaje con el stack de `plan.md` |
|---|---|---|
| Gráficas del CMI | Chart.js | Encaja: es «una librería de gráficos en JavaScript» (`P§6`); se inicializa sobre un `<canvas>` de Blade |
| Tablero Kanban | SortableJS | Encaja: JS puro, sin framework; el arrastre debe tener alternativa por teclado (WCAG 2.2, criterio 2.5.7) |
| Diagrama de Gantt | Frappe Gantt | Encaja: JS puro con SVG. **Fuera de los 3 días** (S-11) |
| Generador de PDF | DomPDF (`barryvdh/laravel-dompdf`) | Encaja: renderiza una vista Blade. **Limitación:** no ejecuta JavaScript ni soporta flex/grid; las gráficas de Chart.js no salen en el PDF, así que el PDF muestra tablas o imágenes generadas aparte |
| Generador de Excel | Laravel Excel (`maatwebsite/excel`) | Encaja con exportaciones desde colecciones o arrays (`FromCollection`/`FromArray`); `FromQuery` asume el constructor de consultas SQL y hay que verificarlo con `laravel-mongodb`. **Fuera de los 3 días** (S-11) |

**Consecuencias.**
- (−) El PDF no es idéntico visualmente a la pantalla; contiene los mismos datos (RQ-12).

### ADR-008: Pipeline de CI/CD en GitHub Actions con SonarQube Community efímero y Quality Gate bloqueante

**Estado:** Aceptada (pipeline impuesto por el docente; SonarQube efímero decidido por el equipo, `DE-05`) · **Fuente:** `P§7`, `R-001`, `C-5`, RQ-07

**Contexto.** Cada PR ejecuta, en orden: build y análisis estático (Pint, Larastan), tests con cobertura (Pest), SonarQube con Quality Gate que bloquea el merge, monitoreo, y un comentario automático. Todo gratuito y sin servicios adicionales en la nube (`DE-05`).

| Opción | Pros | Contras |
|---|---|---|
| **A. SonarQube Community como servicio del job (efímero, en el runner)** | Gratuito; sin infraestructura propia; mismo contenedor que en local | Arranque lento en cada ejecución; el servidor desaparece al terminar el job |
| B. SonarQube persistente en el host objetivo | El enlace del Quality Gate sigue vivo | El host debe ser accesible desde GitHub; más operación |
| C. SonarCloud | Decoración nativa del PR | Servicio en la nube: descartado por `DE-05` |

**Decisión.** Opción A. El job espera el resultado del Quality Gate (API de SonarQube) y falla si no pasa. La protección de rama exige ese check, y así se bloquea el merge.

**Consecuencias.**
- (+) Pest con cobertura (PCOV o Xdebug en la imagen de CI) genera el informe Clover que consume SonarQube.
- (−) SonarQube Community no analiza ramas ni PR por separado (eso es de ediciones de pago): cada ejecución analiza el código del PR como proyecto principal en un servidor vacío, por lo que **no hay comparación con el código nuevo** y el Quality Gate se aplica al código completo.
- (−) **Conflicto con `P§7.5` / `R-001`:** el comentario debe incluir el estado del Quality Gate «con enlace», pero el SonarQube efímero ya no existe cuando alguien abre el enlace.
- **SUPUESTO S-14 (`DE-12`, pendiente de confirmar con el docente):** antes de apagar SonarQube, el job consulta su API, publica el estado del Quality Gate en el comentario del PR y adjunta el informe como **artefacto del job**. El «enlace» del comentario apunta a ese artefacto.
  - *Alternativa* si el docente exige un enlace al panel en vivo: SonarQube persistente en el host objetivo, analizado desde el runner autohospedado (ADR-010).

### ADR-009: Observabilidad con Prometheus (pull) y Grafana, en cada PR y en el entorno objetivo

**Estado:** Aceptada (impuesta por el docente; herramientas por el equipo, `DE-07`) · **Fuente:** `P§6`, `P§7`, `R-011`, RQ-08

**Contexto.** En cada PR: entorno efímero, prueba de carga corta y métricas de latencia p95, tasa de errores, peticiones por segundo y memoria con Prometheus; panel de Grafana exportado; métricas en el comentario del PR. En producción: panel siempre disponible y alertas.

| Opción | Pros | Contras |
|---|---|---|
| **A. Exportador de métricas en la app (cliente PHP de Prometheus) + Prometheus (pull) + Grafana con panel versionado + k6 para la carga** | Modelo nativo de Prometheus; panel como código, igual en local, CI y producción; todo gratuito | Una librería más en la app y un contenedor más en CI |
| B. Solo logs o un servicio SaaS | Menos piezas | Contradice `P§7` y `DE-05` |

**Decisión.** Opción A.

**Consecuencias.**
- (+) Las cuatro métricas salen de un histograma de duración de peticiones y de contadores por código de respuesta.
- (−) Con PHP-FPM cada petición vive en un proceso distinto. El cliente PHP de Prometheus necesita un almacenamiento compartido: se propone el adaptador **APCu**, que no añade servicios (S-12). Redis añadiría un contenedor que `C-7` obliga a justificar.
- (−) **Ajuste sobre `DE-05`:** la decisión decía «app + MongoDB» en el entorno efímero, pero `P§7.4` exige además prueba de carga, Prometheus y un panel de Grafana en cada PR. Prevalece el enunciado: el entorno efímero de CI levanta **app, MongoDB, Prometheus, Grafana y k6**, además de SonarQube.
- (−) El panel de Grafana efímero tampoco existe después del job; `P§7.5` admite «enlace **o captura**», así que en CI se publica una **captura**. La genera el **renderizador de imágenes de Grafana**, un contenedor efímero más en el runner al que Grafana llama por HTTP (`DE-16`).
- **Alertas (`DE-13`):** Prometheus evalúa las reglas de alerta y **Alertmanager** las enruta. Es un contenedor más, que se justifica (`C-7`) porque `P§7` y `R-011` exigen alertas en producción. En local se levanta también, con un perfil de Docker Compose, y envía las alertas a **Mailpit**, que simula el receptor (`DE-15`, `DE-18`). En producción, fuera de los 3 días. Los umbrales y el destino en producción: **PENDIENTE P-13**.

### ADR-010: Un mismo Docker Compose para local, CI y entorno objetivo de producción

**Estado:** Aceptada (Docker Compose impuesto por el docente; uso en producción decidido por el equipo, `DE-06`) · **Fuente:** `P§6`, `P§7`, `R-001`, RQ-10

**Contexto.** `P§6` pide Docker Compose para app, MongoDB, SonarQube, Prometheus y Grafana. `P§7` pide despliegue al hacer merge a `main`. El equipo decide usar el mismo Compose en un único host (servidor o máquina virtual) marcado como «entorno objetivo» (`DE-06`).

| Opción | Pros | Contras |
|---|---|---|
| **A. El mismo Compose en local, CI y un único host objetivo** | Un solo archivo; paridad entre entornos; gratuito | Sin alta disponibilidad |
| B. Orquestador (Kubernetes) o PaaS en la nube | Alta disponibilidad y escalado | Complejidad y coste desproporcionados; contradice `DE-05` |

**Decisión.** Opción A.

**Consecuencias.**
- (−) **Sin alta disponibilidad ni nube:** si cae el host cae el sistema; la recuperación es manual (`DE-06`).
- (−) MongoDB en un solo nodo; los respaldos quedan fuera de alcance.
- **Despliegue (`DE-14`):** un **runner autohospedado** de GitHub Actions instalado en el host objetivo ejecuta `docker compose pull` y `docker compose up`, solo para la rama principal. El runner abre la conexión hacia GitHub (HTTPS saliente), así que el host no necesita puertos de entrada para desplegar. **Fuera de los 3 días.**
- (−) El runner autohospedado ejecuta código del repositorio en el host de producción. Por eso solo debe aceptar trabajos de la rama principal, nunca de PR de forks.
- (−) `docker compose pull` necesita un registro desde el que descargar la imagen construida de la app: es el **registro de contenedores de GitHub** (`ghcr.io`), gratuito para imágenes públicas (`DE-17`).

### ADR-011: Desarrollo guiado por especificaciones (SDD) con GitHub Spec Kit

**Estado:** Aceptada (impuesta por el docente) · **Fuente:** `R§1`, `R§2`, `R§3`

**Contexto.** El producto se divide en 12 specs pequeñas. Cada una recorre `specify → clarify → plan → (checklist) → tasks → analyze → implement` y termina en un PR que pasa el pipeline. La constitución fija principios no negociables.

| Opción | Pros | Contras |
|---|---|---|
| **A. SDD con Spec Kit y constitución** | Separa el qué del cómo; trazabilidad requisito → tarea → PR; reparto por specs | Ceremonia por spec |
| B. Desarrollo directo | Más rápido al principio | Sin trazabilidad; incumple el método pedido |

**Decisión.** Opción A. Esta arquitectura debe cumplir la constitución (`R§2.1`).

**Consecuencias.**
- (+) Cada spec tiene un dueño y una definición de terminado (`R§1`).
- (−) 001 → 002 → 003 son el camino crítico (`R§3.2`).

---

## e) Insumos para los diagramas

> Los nombres de componentes y participantes son **lógicos** y en español porque todavía no hay código (S-01). Los nombres de actores, clases y componentes son idénticos en todas las secciones.

### e.1 Actores

| Id | Nombre | Tipo | Fuente |
|---|---|---|---|
| superadmin | Superadmin | humano | `P§2` |
| gerente | Gerente de proyecto | humano | `P§2` (rol global «Administrador») |
| aprobador | Aprobador | humano (rol por proyecto; el sponsor lo tiene) | `P§3`, `R-004`, `DE-01`, `DE-02` |
| miembro | Miembro del equipo | humano (rol por proyecto) | `R-007`, `DE-03` |
| desarrollador | Desarrollador | humano | `P§7`, `R§1` |
| github-actions | GitHub Actions | sistema | `P§7` |
| sonarqube | SonarQube | sistema | `P§6`, `P§7` |
| prometheus | Prometheus | sistema | `P§6`, `P§7` |
| grafana | Grafana | sistema | `P§6`, `P§7` |
| alertmanager | Alertmanager | sistema (fuera de los 3 días) | `P§7`, `R-011`, `DE-13` |

El **cliente** no es actor: no tiene acceso al sistema y el gerente registra su conformidad (`DE-02`). El **servicio de correo** de recuperación de contraseña lo simula **Mailpit** en local (`DE-15`); se dibuja como componente y como contenedor, no como actor.

### e.2 Casos de uso

Nombres en infinitivo. «inc» = include; «ext» = extend.

**Paquete «Acceso y administración»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-01 | Iniciar sesión | Superadmin, Gerente de proyecto, Aprobador, Miembro del equipo | - | `R-002`, `DE-02`, `DE-03` |
| CU-02 | Recuperar contraseña | - | ext → CU-01 [el usuario olvidó su contraseña] | `R-002` |
| CU-03 | Gestionar usuarios | Superadmin | - (crear, desactivar, asignar rol global) | `P§2`, `R-002` |
| CU-04 | Consultar bitácora de auditoría | Superadmin | - | `R-002` |
| CU-05 | Configurar catálogos y plantillas | Superadmin | - (incluye entregables obligatorios por fase) | `P§2`, `R-003` |
| CU-06 | Configurar indicadores y umbrales | Superadmin | - | `P§2`, `R-010` |

**Paquete «Portafolio y fases»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-07 | Registrar proyecto | Superadmin | inc → CU-08 | `P§2`, `R-003` |
| CU-08 | Asignar gerente | Superadmin | - | `P§2` |
| CU-09 | Consultar portafolio | Superadmin | - (filtros por fase, gerente y estado) | `R-003` |
| CU-39 | Gestionar miembros del proyecto | Gerente de proyecto | - (asignar Aprobador y Miembros) | `DE-01`, `DE-03`, S-09 |
| CU-10 | Proponer avance de fase | Gerente de proyecto | inc → CU-11 | `P§3`, `R-003`, `DE-01` |
| CU-11 | Verificar entregables obligatorios | (incluido) | - | `P§3`, `R-003` |
| CU-12 | Aprobar avance de fase | Aprobador | inc → CU-11 | `P§3`, `DE-01` |

**Paquete «Inicio»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-13 | Elaborar acta de constitución | Gerente de proyecto | - | `P§3`, `R-004` |
| CU-14 | Registrar interesados | Gerente de proyecto | - (matriz poder/interés) | `P§3`, `R-004` |
| CU-15 | Aprobar acta de constitución | Aprobador | - (el sponsor) | `P§3`, `R-004`, `DE-02` |

**Paquete «Planificación»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-16 | Elaborar plan del proyecto | Gerente de proyecto | - (enfoque; EDT/WBS o backlog; cronograma; presupuesto; RACI; comunicaciones; calidad) | `P§3`, `R-006` |
| CU-17 | Gestionar riesgos | Gerente de proyecto | - | `P§3`, `R-006`, `R-008` |
| CU-41 | Proponer líneas base | Gerente de proyecto | - | `R-006`, `DE-01` |
| CU-18 | Aprobar líneas base | Aprobador | - | `R-006`, `DE-01` |

**Paquete «Ejecución»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-19 | Gestionar tareas | Gerente de proyecto | - (Kanban) | `P§3`, `R-007` |
| CU-40 | Actualizar mis tareas | Miembro del equipo | - (estado y avance de sus tareas) | `R-007`, `DE-03` |
| CU-20 | Registrar horas y costos reales | Gerente de proyecto | - | `P§3`, `R-007` (¿también el miembro? **P-24**) |
| CU-21 | Registrar incidentes | Gerente de proyecto | - | `P§3`, `R-007` |
| CU-22 | Presentar entregable | Gerente de proyecto | - | `R-007` |
| CU-23 | Registrar conformidad del cliente | Gerente de proyecto | - (aceptación o rechazo con fecha, comentario y adjunto) | `P§3`, `R-007`, `DE-02` |

**Paquete «Seguimiento, control y cierre»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-24 | Calcular valor ganado | Gerente de proyecto | - | `P§3`, `R-008` |
| CU-25 | Proponer solicitud de cambio | Gerente de proyecto | - | `P§3`, `R-008`, `DE-01` |
| CU-26 | Aprobar solicitud de cambio | Aprobador | - | `P§3`, `R-008`, `DE-01` |
| CU-27 | Registrar lecciones aprendidas | Gerente de proyecto | - | `P§3`, `R-008`, `R-009` |
| CU-28 | Cerrar proyecto | Gerente de proyecto | inc → CU-29 | `P§3`, `R-009` |
| CU-29 | Generar informe final | (incluido) | - | `P§3`, `R-009` |

**Paquete «Cuadros de mando»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-30 | Consultar CMI de proyecto | Gerente de proyecto, Superadmin | - (Superadmin en lectura) | `P§4`, `R-005` |
| CU-31 | Consultar CMI de portafolio | Superadmin | - | `P§4` |
| CU-32 | Exportar cuadro de mando | Gerente de proyecto, Superadmin | - (PDF y Excel) | `P§4`, `R-010` |

**Paquete «Calidad y operación»**

| Código | Nombre | Actores | Relaciones | Fuente |
|---|---|---|---|---|
| CU-33 | Verificar Pull Request | Desarrollador, GitHub Actions | inc → CU-34, CU-35, CU-36 | `P§7` |
| CU-34 | Evaluar Quality Gate | SonarQube | - | `P§7.3` |
| CU-35 | Medir rendimiento en entorno efímero | Prometheus, Grafana | - | `P§7.4`, `R-011` |
| CU-36 | Publicar comentario de resultados | GitHub Actions | - | `P§7.5` |
| CU-37 | Desplegar a producción | GitHub Actions | - (runner autohospedado, solo rama principal; fuera de los 3 días) | `P§7`, `DE-14` |
| CU-38 | Emitir alerta de monitoreo | Prometheus, Alertmanager | - (en local con su perfil de Compose y destino Mailpit, `DE-15` y `DE-18`; en producción, fuera de los 3 días; umbrales pendientes, P-13) | `P§7`, `R-011`, `DE-13` |

### e.3 Entidades del dominio (vista lógica)

Tipos tentativos (S-03). `-` atributo privado, `+` operación pública.

**Paquete «Acceso, portafolio y fases»**

| Entidad | Atributos clave | Operaciones clave | Fuente |
|---|---|---|---|
| Usuario | `nombre: String`, `correo: String`, `rol: Rol [0..1]`, `activo: Boolean` | `desactivar()`, `asignarRol(rol)` | `P§2`, `R-002`, S-10 |
| Rol «enumeration» | `SUPERADMIN`, `ADMINISTRADOR` | - | `P§2` |
| Membresia | `rol: RolProyecto`, `desde: Date` | - | `DE-01`, `DE-03` |
| RolProyecto «enumeration» | `APROBADOR`, `MIEMBRO` | - | `DE-01`, `DE-03` |
| Proyecto | `nombre: String`, `faseActual: Fase`, `estado: String`, `archivado: Boolean` | `puedeAvanzar(): Boolean`, `avanzarFase(aprobacion)`, `archivar()` | `P§2`, `P§3`, `R-003` |
| FaseProyecto | `fase: Fase`, `fechaInicio: Date`, `completada: Boolean` | `entregablesPendientes(): List` | `P§3`, `DE-04` |
| Fase «enumeration» | `INICIO`, `PLANIFICACION`, `EJECUCION`, `SEGUIMIENTO_Y_CONTROL`, `CIERRE` | - | `P§3` |
| DominioDesempeno «enumeration» | los 8 dominios de PMBOK 7 | - | `MD`, `P§3` |
| EntregableObligatorio | `nombre: String`, `dominios: DominioDesempeno[*]`, `completado: Boolean` | `completar()` | `P§3`, `R-003` (S-04) |
| AprobacionFase | `fecha: DateTime`, `comentario: String`, `aprobada: Boolean` | - | `P§3`, `DE-01` |
| RegistroAuditoria | `accion: String`, `entidad: String`, `fecha: DateTime`, `valorAnterior`, `valorNuevo` | - | `P§2`, `R-002` |

**Paquete «Inicio y planificación»**

| Entidad | Atributos clave | Operaciones clave | Fuente |
|---|---|---|---|
| ActaConstitucion | `objetivo`, `justificacion`, `alcanceAltoNivel`, `presupuestoPreliminar: Decimal`, `fechaInicio`, `fechaFin`, `supuestos`, `restricciones`, `aprobada: Boolean` | `aprobar(aprobador, comentario)` | `P§3`, `R-004` |
| Interesado | `nombre`, `rol`, `poder`, `interes`, `estrategia` | - | `P§3`, `R-004` |
| PlanProyecto | `enfoque: EnfoqueDesarrollo`, `planComunicaciones: String`, `criteriosCalidad: String[*]` | - | `P§3`, `R-006`, `DE-04` |
| EnfoqueDesarrollo «enumeration» | `PREDICTIVO`, `AGIL`, `HIBRIDO` | - | `P§3` |
| AsignacionRaci | `actividad`, `persona`, `responsabilidad` (R/A/C/I) | - | `P§3`, `R-006` |
| Riesgo | `descripcion`, `probabilidad`, `impacto`, `respuesta`, `responsable`, `estado`, `disparadores` | `severidad(): Number` (= probabilidad × impacto) | `P§3`, `R-006`, `R-008` |
| LineaBase | `tipo: TipoLineaBase`, `version: Integer`, `fechaAprobacion: Date`, `vigente: Boolean` | `nuevaVersion(cambio): LineaBase` | `R-006`, `R-008` |
| TipoLineaBase «enumeration» | `ALCANCE`, `CRONOGRAMA`, `COSTO` | - | `R-006` |
| ElementoAlcance | `nombre`, `tipo` (paquete EDT o ítem de backlog), `prioridad` | - | `R-006` |
| Actividad | `nombre`, `inicio: Date`, `fin: Date`, `esHito: Boolean` | - | `R-006` |
| PartidaPresupuesto | `concepto`, `monto: Decimal` | - | `R-006` |

**Paquete «Ejecución, control y cierre»**

| Entidad | Atributos clave | Operaciones clave | Fuente |
|---|---|---|---|
| Tarea | `titulo`, `estado`, `avance: Percent`, `fechaInicio`, `fechaFin` | `actualizarAvance(pct)` | `P§3`, `R-007` |
| RegistroHoras | `fecha: Date`, `horas: Decimal`, `costo: Decimal` | - | `P§3`, `R-007` |
| Incidente | `descripcion`, `prioridad`, `responsable`, `resolucion` | `resolver(resolucion)` | `P§3`, `R-007` |
| Entregable | `nombre`, `estado` | `presentar()`, `registrarConformidad(evidencia)` | `P§3`, `R-007` (S-04) |
| EvidenciaConformidad | `fecha: Date`, `aceptado: Boolean`, `comentario: String`, `motivo: String`, `adjunto: Archivo` | - | `R-007`, `DE-02` |
| SolicitudCambio | `descripcion`, `justificacion`, `analisisImpacto`, `estado`, `fecha` | `aprobar(aprobador)`, `rechazar(aprobador, motivo)` | `P§3`, `R-008`, `DE-01` |
| CorteValorGanado | `fechaCorte: Date`, `pv`, `ev`, `ac` | `cv()`, `sv()`, `cpi()`, `spi()`, `eac()`, `etc()`, `vac()` | `P§3`, `R-008` (EAC: **P-10**) |
| LeccionAprendida | `descripcion`, `fecha` | - | `P§3`, `R-008`, `R-009` |
| InformeFinal | `comparacionAlcance`, `comparacionPlazo`, `comparacionCosto`, `comparacionCalidad` | - | `P§3`, `R-009` |

**Paquete «Cuadros de mando»**

| Entidad | Atributos clave | Operaciones clave | Fuente |
|---|---|---|---|
| Indicador | `nombre`, `perspectiva: Perspectiva`, `meta`, `umbralAmarillo`, `umbralRojo` | `semaforo(valor): Semaforo` | `P§4`, `R-010` |
| Perspectiva «enumeration» | `FINANCIERA`, `CLIENTE_E_INTERESADOS`, `PROCESOS_INTERNOS`, `APRENDIZAJE_Y_CRECIMIENTO` | - | `P§4` |
| Semaforo «enumeration» | `VERDE`, `AMARILLO`, `ROJO` | - | `P§4` |
| MedicionIndicador | `fecha`, `valor` | - | `P§4`, `R-010` |

**Relaciones y multiplicidades** (composición = el objeto no existe sin su todo; si se embebe o no lo decide ADR-002)

| De | A | Tipo | Mult. (de → a) | Fuente |
|---|---|---|---|---|
| Usuario | Proyecto | asociación «gestiona» | 1 → 0..* | `P§2` |
| Membresia | Usuario | asociación | 0..* → 1 | `DE-01` |
| Membresia | Proyecto | asociación | 0..* → 1 | `DE-01` |
| FaseProyecto | Proyecto | composición | 5 → 1 | `P§3` |
| EntregableObligatorio | FaseProyecto | composición | 0..* → 1 | `R-003` |
| AprobacionFase | FaseProyecto | composición | 0..* → 1 | `P§3` |
| AprobacionFase | Usuario | asociación «aprobada por» | 0..* → 1 | `DE-01` |
| RegistroAuditoria | Usuario | asociación «realizada por» | 0..* → 1 | `P§2` |
| ActaConstitucion | Proyecto | composición | 0..1 → 1 | `R-004` |
| Interesado | Proyecto | composición | 0..* → 1 | `R-004` |
| PlanProyecto | Proyecto | composición | 0..1 → 1 | `R-006` |
| AsignacionRaci | PlanProyecto | composición | 0..* → 1 | `R-006`, `DE-04` |
| Riesgo | Proyecto | composición | 0..* → 1 | `R-006` |
| LineaBase | Proyecto | composición | 0..* → 1 | `R-006`, `R-008` |
| ElementoAlcance / Actividad / PartidaPresupuesto | LineaBase | composición | 0..* → 1 | `R-006`, `DE-04` |
| Tarea | Proyecto | composición | 0..* → 1 | `R-007` |
| Tarea | Usuario | asociación «responsable» | 0..* → 0..1 | `R-007`, `DE-03` |
| Tarea | Actividad | asociación «deriva de» | 0..* → 0..1 | `R-007` |
| RegistroHoras | Tarea | composición | 0..* → 1 | `R-007` |
| Incidente | Proyecto | composición | 0..* → 1 | `R-007` |
| Entregable | Proyecto | composición | 0..* → 1 | `R-007` |
| EvidenciaConformidad | Entregable | composición | 0..* → 1 | `DE-02` |
| SolicitudCambio | Proyecto | composición | 0..* → 1 | `R-008` |
| SolicitudCambio | LineaBase | asociación «genera» | 0..1 → 0..1 | `R-008` |
| CorteValorGanado | Proyecto | composición | 0..* → 1 | `R-008` |
| LeccionAprendida | Proyecto | composición | 0..* → 1 | `R-008`, `R-009` |
| InformeFinal | Proyecto | composición | 0..1 → 1 | `R-009` |
| MedicionIndicador | Indicador | composición | 0..* → 1 | `R-010` |
| MedicionIndicador | Proyecto | asociación | 0..* → 0..1 | `P§4` (proyecto o portafolio) |

**Estados de entidades clave**

| Entidad | Estados | Transiciones | Fuente |
|---|---|---|---|
| Proyecto | En inicio → En planificación → En ejecución → En seguimiento y control → En cierre → Archivado | `aprobarAvance() [entregables completos] / registrarAprobacion()`; `aprobarCierre() [entregables aceptados y sin cambios pendientes] / archivar()` | `P§3`, `R-003`, `R-009`, `DE-01` (retroceso: **P-15**) |
| Entregable | En trabajo → Presentado → Aceptado / Rechazado; Rechazado → En trabajo | `presentar()`, `registrarConformidad() [aceptado]`, `registrarConformidad() [rechazado] / guardarMotivo()`, `retomar()` | `R-007`, `DE-02` |
| SolicitudCambio | Pendiente → Aprobada / Rechazada | `aprobar() / nuevaVersionLineaBase()`, `rechazar()` | `R-008`, `DE-01` |

### e.4 Escenarios principales (secuencias BCE)

Solo los 8 casos de uso arquitectónicamente significativos tienen secuencia. **Los demás casos de uso quedan sin secuencia a propósito** (el validador lo avisa).

Roles: **A** actor, **B** boundary (vista Blade o el PR), **C** control (Controller, Form Request, Policy, Service o el flujo de CI), **E** entity, **caja «database» / «external system»**.

| # | Caso de uso | Participantes (rol) | Flujo principal | Rama de error |
|---|---|---|---|---|
| ESC-01 | CU-01 Iniciar sesión | Gerente de proyecto (A); Pantalla de inicio de sesión (B); Controlador de autenticación (C); Servicio de auditoría (C); Usuario (E); RegistroAuditoria (E); MongoDB (caja «database») | credenciales → buscar usuario → verificar → auditar → redirigir a su CMI | [credenciales inválidas o usuario desactivado] → mensaje de error |
| ESC-02 | CU-30 Consultar CMI de proyecto | Gerente de proyecto (A); Vista del CMI de proyecto (B); Controlador de CMI (C); Política de proyecto (C); Servicio de indicadores (C); Proyecto (E); Indicador (E); MongoDB | autorizar → calcular indicadores → semáforos | [no es el gerente asignado] → acceso denegado (403) |
| ESC-03 | CU-10 Proponer avance de fase | Gerente de proyecto (A); Vista de fases del proyecto (B); Controlador de fases (C); Política de proyecto (C); Servicio de fases (C); Servicio de auditoría (C); Proyecto (E); EntregableObligatorio (E); RegistroAuditoria (E); MongoDB | autorizar → verificar entregables → registrar propuesta → auditar | [hay entregables obligatorios pendientes] → listar lo que falta |
| ESC-04 | CU-13 Elaborar acta de constitución | Gerente de proyecto (A); Formulario del acta (B); Controlador del acta (C); Validación del acta (C); Servicio de auditoría (C); ActaConstitucion (E); RegistroAuditoria (E); MongoDB | validar → guardar → auditar | [datos inválidos] → errores en línea por campo |
| ESC-05 | CU-24 Calcular valor ganado | Gerente de proyecto (A); Vista de valor ganado (B); Controlador de seguimiento (C); Servicio de EVM (C); LineaBase (E); Tarea (E); RegistroHoras (E); CorteValorGanado (E); MongoDB | fecha de corte → PV de la línea base vigente → EV de tareas → AC de horas → índices → guardar corte | [no hay línea base aprobada] → aviso (S-05) |
| ESC-06 | CU-26 Aprobar solicitud de cambio | Aprobador (A); Vista de solicitudes de cambio (B); Controlador de cambios (C); Política de proyecto (C); Servicio de líneas base y cambios (C); Servicio de auditoría (C); SolicitudCambio (E); LineaBase (E); RegistroAuditoria (E); MongoDB | autorizar (Aprobador del proyecto) → aprobar → nueva versión de la línea base → auditar | [el Aprobador rechaza] → rechazar con motivo; la línea base no cambia |
| ESC-07 | CU-28 Cerrar proyecto | Gerente de proyecto (A); Vista de cierre (B); Controlador de cierre (C); Servicio de fases (C); Proyecto (E); Entregable (E); SolicitudCambio (E); InformeFinal (E); MongoDB | verificar entregables aceptados y cambios resueltos → generar informe final → proponer cierre | [entregables sin aceptar o cambios pendientes] → lista de bloqueos |
| ESC-08 | CU-33 Verificar Pull Request | Desarrollador (A); Pull Request (B); GitHub Actions (C); SonarQube (caja «external system»); Prometheus (caja «external system»); Grafana (caja «external system») | abrir PR → pasos internos de GitHub Actions como mensajes a sí mismo (build y análisis estático; tests con cobertura; adjuntar el informe de SonarQube como artefacto, S-14; levantar el entorno efímero y ejecutar k6) → análisis SonarQube → Quality Gate → métricas → captura del panel → comentario | [Quality Gate falla] → check en rojo, merge bloqueado; el comentario se publica igual |

### e.5 Componentes por capa y dependencias (vista de desarrollo)

«Fuera de los 3 días» según S-11.

| Capa | Componente | Tipo | Detalle (librería / alcance) | Fuente |
|---|---|---|---|---|
| Presentación | Vistas Blade | componente | Blade + Tailwind CSS | `P§6` |
| Presentación | Gráficas del CMI | componente | Chart.js | `P§6`, `DE-07` |
| Presentación | Tablero Kanban | componente | SortableJS | `R-007`, `DE-07` |
| Presentación | Diagrama de Gantt | componente | Frappe Gantt · fuera de los 3 días | `R-006`, `DE-07` |
| HTTP | Controladores | componente | Controllers delgados | `P§6` |
| HTTP | Form Requests | componente | Validación | `P§6` |
| HTTP | Autenticación | componente | Inicio de sesión y recuperación de contraseña | `R-002` |
| Autorización | Policies y Gates | componente | Rol global + membresía por proyecto | `P§2`, ADR-003 |
| Negocio | Servicio de fases | componente | Motor de fases y cierre | ADR-004 |
| Negocio | Servicio de EVM | componente | Valor ganado | `R-008` |
| Negocio | Servicio de indicadores | componente | KPIs y semáforos | `P§4` |
| Negocio | Servicio de líneas base y cambios | componente | Versionado | ADR-005 |
| Negocio | Servicio de auditoría | componente | Bitácora | ADR-006 |
| Negocio | Servicio de exportación | componente | Orquesta PDF y Excel | `P§4` |
| Integración | Generador de PDF | componente | DomPDF | `DE-07` |
| Integración | Generador de Excel | componente | Laravel Excel · fuera de los 3 días | `DE-07` |
| Integración | Exportador de métricas | componente | Cliente PHP de Prometheus (APCu, S-12) | ADR-009 |
| Datos | Modelos | componente | `mongodb/laravel-mongodb` | `P§6` |
| Datos | MongoDB | base_datos | MongoDB | `P§6` |
| Calidad y observabilidad | GitHub Actions | externo | Flujos en `.github/workflows/` | `P§7` |
| Calidad y observabilidad | Análisis estático | componente | Laravel Pint + Larastan | `P§7` |
| Calidad y observabilidad | Pruebas automatizadas | componente | Pest (cobertura con PCOV o Xdebug) | `P§6`, `DE-07` |
| Calidad y observabilidad | Prueba de carga | componente | k6 | `P§7.4`, `DE-07` |
| Calidad y observabilidad | SonarQube | externo | Community, efímero en CI | ADR-008 |
| Calidad y observabilidad | Prometheus | externo | Recolección pull | ADR-009 |
| Calidad y observabilidad | Grafana | externo | Panel versionado | ADR-009 |
| Calidad y observabilidad | Alertmanager | externo | Enrutado de alertas | `DE-13`, `DE-18` |
| Calidad y observabilidad | Renderizador de imágenes de Grafana | externo | Captura del panel en CI | `DE-16` |
| Calidad y observabilidad | Mailpit | externo | Simula el correo y el receptor de alertas | `DE-15` |

**Dependencias** (de → a «interfaz»):
- Vistas Blade → Gráficas del CMI, Tablero Kanban, Diagrama de Gantt.
- Controladores → Vistas Blade, Form Requests, Policies y Gates, Servicio de fases, Servicio de EVM, Servicio de indicadores, Servicio de líneas base y cambios, Servicio de exportación.
- Autenticación → Modelos, Servicio de auditoría.
- Policies y Gates → Modelos.
- Servicio de fases → Servicio de auditoría, Modelos.
- Servicio de líneas base y cambios → Servicio de auditoría, Modelos.
- Servicio de indicadores → Servicio de EVM, Modelos.
- Servicio de EVM → Modelos.
- Servicio de auditoría → Modelos.
- Servicio de exportación → Servicio de indicadores, Generador de PDF, Generador de Excel.
- Modelos → MongoDB «MongoDB wire».
- Prometheus → Exportador de métricas «métricas HTTP».
- Grafana → Prometheus «PromQL».
- Prometheus → Alertmanager «alertas».
- GitHub Actions → Análisis estático, Pruebas automatizadas, SonarQube, Prueba de carga «trigger».
- Prueba de carga → Controladores «HTTP».
- Grafana → Renderizador de imágenes de Grafana «HTTP».
- Alertmanager → Mailpit «SMTP».
- Autenticación → Mailpit «SMTP» (correo de recuperación de contraseña).

### e.6 Infraestructura (vista física)

Puertos por defecto (S-02). El puerto y el servidor web de la app no están decididos (**P-07**), así que los enlaces hacia la app solo dicen «HTTP».

**Entorno local - Docker Compose** (`P§6`)

| Nodo | Estereotipo | Dentro de | Componentes |
|---|---|---|---|
| Equipo del desarrollador | device (artefacto: Navegador web) | - | - |
| Docker Engine (local) | execution environment | Equipo del desarrollador | - |
| app | container | Docker Engine (local) | componentes de la aplicación |
| mongodb | container | Docker Engine (local) | MongoDB |
| sonarqube :9000 | container | Docker Engine (local) | SonarQube |
| prometheus | container | Docker Engine (local) | Prometheus |
| grafana :3000 | container | Docker Engine (local) | Grafana |
| alertmanager | container | Docker Engine (local), con su perfil de Compose | Alertmanager (`DE-18`) |
| mailpit | container | Docker Engine (local) | Mailpit (`DE-15`) |

Enlaces: app → mongodb «TCP :27017»; prometheus → app «HTTP (pull)»; grafana → prometheus «HTTP :9090»; prometheus → alertmanager «HTTP :9093»; alertmanager → mailpit «SMTP :1025»; app → mailpit «SMTP :1025».

**Entorno de CI - por cada PR** (`P§7`, ADR-008, ADR-009)

| Nodo | Estereotipo | Dentro de | Componentes |
|---|---|---|---|
| GitHub | external system | - | - |
| Runner de GitHub Actions | execution environment | - | GitHub Actions, Análisis estático, Pruebas automatizadas |
| app (efímera) | container | Runner | componentes de la aplicación |
| mongodb (efímera) | container | Runner | MongoDB |
| sonarqube (efímero) :9000 | container | Runner | SonarQube |
| prometheus (efímero) | container | Runner | Prometheus |
| grafana (efímero) :3000 | container | Runner | Grafana |
| k6 | container | Runner | Prueba de carga |
| renderizador de Grafana (efímero) | container | Runner | Renderizador de imágenes de Grafana (`DE-16`) |

Enlaces: Runner → GitHub «HTTPS (API)»; k6 → app «HTTP»; app → mongodb «TCP :27017»; prometheus → app «HTTP (pull)»; grafana → prometheus «HTTP :9090»; grafana → renderizador «HTTP :8081».

**Entorno objetivo de producción** (`P§7`, ADR-010) - *fuera de los 3 días*

| Nodo | Estereotipo | Dentro de | Componentes |
|---|---|---|---|
| Equipo del usuario | device (artefacto: Navegador web) | - | - |
| Host de producción | device (servidor o máquina virtual) | - | - |
| Docker Engine (producción) | execution environment | Host de producción | - |
| app, mongodb, sonarqube :9000, prometheus, grafana :3000 | container | Docker Engine (producción) | los mismos que en local (mismo Compose, `DE-06`) |
| alertmanager | container | Docker Engine (producción) | Alertmanager (fuera de los 3 días, `DE-13`, S-13) |
| Runner autohospedado | execution environment | Host de producción | GitHub Actions (fuera de los 3 días, `DE-14`) |
| GitHub | external system | - | - |

Enlaces:
- Equipo del usuario → app «HTTP».
- app → mongodb «TCP :27017».
- prometheus → app «HTTP (pull)».
- grafana → prometheus «HTTP :9090».
- prometheus → alertmanager «HTTP :9093» (puerto por defecto, S-02).
- Runner autohospedado → GitHub «HTTPS (saliente)».
- Runner autohospedado → Docker Engine (producción) «socket de Docker (compose pull / up)».

El registro de imágenes es el de GitHub (`ghcr.io`, `DE-17`), parte del sistema externo GitHub: no se dibuja aparte.

### e.7 Procesos con responsables (vista de procesos)

| # | Proceso | Carriles | Pasos y decisiones | Fuente |
|---|---|---|---|---|
| PR-01 | Avance de fase | Gerente de proyecto; Servicio de fases; Aprobador | completar entregables → proponer avance → ¿entregables completos? [no] → mostrar faltantes / [sí] → notificar al Aprobador → ¿aprueba? [no] → registrar rechazo con comentario / [sí] → registrar aprobación y auditar → ¿era Cierre? [sí] → archivar / [no] → activar la siguiente fase | `P§3`, `R-003`, `R-009`, `DE-01` |
| PR-02 | Control de cambios | Gerente de proyecto; Aprobador; Servicio de líneas base y cambios | registrar solicitud → evaluar impacto → ¿aprobada? [sí] → nueva versión de la línea base → auditar / [no] → registrar rechazo → auditar | `P§3`, `R-008`, `DE-01` |
| PR-03 | Conformidad de entregables | Gerente de proyecto; Miembro del equipo | presentar entregable al cliente (fuera del sistema) → registrar conformidad con evidencia → ¿aceptado? [sí] → marcar aceptado / [no] → registrar motivo → el miembro retoma el trabajo | `R-007`, `DE-02`, `DE-03` |
| PR-04 | Pipeline de Pull Request | Desarrollador; GitHub Actions; SonarQube; Prometheus | abrir PR → análisis estático → tests con cobertura → análisis → ¿Quality Gate aprobado? → entorno efímero + carga → métricas → captura del panel → comentario en el PR | `P§7`, ADR-008, ADR-009 |
| PR-05 | Ciclo SDD de una spec | Desarrollador; GitHub Actions | specify → clarify → ¿dudas abiertas? → plan → tasks → analyze → ¿inconsistencias críticas? → implement → abrir PR → pipeline | `R§1`, S-06 |
| PR-06 | Despliegue a producción (fuera de los 3 días) | Desarrollador; GitHub Actions; Runner autohospedado | integrar PR en la rama principal → construir la imagen de la app → `docker compose pull` → `docker compose up` → actualizar paneles y reglas de alerta | `P§7`, `DE-14` |

Nota sobre PR-06: el flujo de despliegue solo se dispara al integrar en la rama `main` (filtro de rama del workflow), por eso el diagrama no lleva una decisión «¿es la rama principal?».

---

## f) Decisiones, PENDIENTES y SUPUESTOS

### f.1 Decisiones del equipo (2026-12-03) y verificación contra el enunciado

| Id | Pendiente que resuelve | Decisión | Verificación contra `prompt.md` / `plan.md` |
|---|---|---|---|
| DE-01 | P-01 | El gerente propone (paso de fase, línea base, cambio) y un **Aprobador** (rol por proyecto, por membresía) aprueba. El Superadmin sigue en solo lectura. Se audita quién aprobó y cuándo | **Compatible.** `P§2` y `R-002` mantienen dos roles globales; los roles por proyecto no son roles del sistema. `R-003` ya dice que el gerente «solicita». `P§2` «independiente» se refiere a otros gerentes. Amplía los seeders de `P§8` (ADR-003) |
| DE-02 | P-02 | El sponsor es un usuario con rol de proyecto Aprobador. El cliente **no** tiene acceso; el gerente registra su conformidad con evidencia (fecha, comentario, adjunto). Un rol Cliente de solo lectura se puede añadir después | **Compatible.** `R-004` «el sponsor debe aprobar el acta». `R-007` «el cliente acepta o rechaza con un motivo»: se cumple con la evidencia que registra el gerente. El adjunto abre **P-19** |
| DE-03 | P-03 | El equipo tiene acceso con el rol de proyecto Miembro: ve el tablero y actualiza sus tareas; no aprueba | **Compatible** con `R-007` («el gerente y su equipo gestionan las tareas») |
| DE-04 | P-08 | Embeber lo acotado que se lee junto y sin vida propia; referenciar lo no acotado, compartido o consultado por separado | **Compatible** y cumple la exigencia de `P§6` de documentarlo (ADR-002) |
| DE-05 | P-11 | Cada ejecución de CI levanta con Docker Compose un entorno efímero y un SonarQube Community. El Quality Gate bloquea el merge. Todo gratuito y local, sin servicios en la nube | **Dos ajustes, prevalece el enunciado:** (1) GitHub y GitHub Actions son servicios en la nube, pero `P§7` los exige; «sin nube» se aplica a servicios *adicionales*. (2) `P§7.4` exige en cada PR prueba de carga, Prometheus y Grafana, así que el entorno efímero incluye app, MongoDB, **Prometheus, Grafana y k6**. **Conflicto abierto:** el enlace al Quality Gate de `P§7.5` y `R-001` no sobrevive al SonarQube efímero (P-20) |
| DE-06 | P-12 | Producción = el mismo Docker Compose en un único host, «entorno objetivo», sin alta disponibilidad ni nube | **Compatible** con `P§7` y `R-011`. Queda abierto cómo despliega GitHub Actions en ese host (P-22) |
| DE-07 | P-07 (parcial) | Nombres funcionales en los diagramas y librería en el detalle: Chart.js, SortableJS, Frappe Gantt, DomPDF, Laravel Excel, cliente PHP de Prometheus, k6, Pest | **Encajan** con `P§6` y el `/speckit.plan` de `R§5` (Laravel, Blade, Tailwind, «librería de gráficos JS», «Pest o PHPUnit»). Matices técnicos en ADR-007 y ADR-009 (DomPDF sin JS, Laravel Excel con MongoDB, APCu para el cliente de Prometheus) |
| DE-08 | P-05 | - | **Resuelto por el enunciado:** `P§4` («abrir el detalle de cada proyecto») y `R-005` («acceso al cuadro de mando de cada proyecto») dan al Superadmin acceso de lectura al CMI de cada proyecto |
| DE-09 | P-17 | Se diagrama la arquitectura objetivo completa; el detalle marca lo que queda fuera de los 3 días | - |
| DE-10 | P-16 | UML en vistas 4+1 con BCE en las secuencias; sin rúbrica escrita, se sigue el plan propuesto | - |
| DE-11 | S-11 | **Confirmado:** quedan fuera de los 3 días el Diagrama de Gantt, la exportación a Excel, el despliegue al entorno objetivo y las alertas | - |
| DE-12 | P-20 | El job consulta la API de SonarQube antes de apagarlo, publica el estado del Quality Gate en el comentario y adjunta el informe como artefacto con su enlace. Alternativa: SonarQube persistente en el host objetivo con runner autohospedado | Se registra como **supuesto S-14**, pendiente de que el docente acepte que el enlace apunte al artefacto (`P§7.5`, `R-001`: «enlace al detalle») |
| DE-13 | P-13 (parcial) | Las alertas las genera Prometheus y las enruta Alertmanager. CU-38 y el componente se dibujan marcados fuera de los 3 días | **Resuelve solo el mecanismo.** P-13 preguntaba también el destino de las alertas y los umbrales, que siguen abiertos (P-13 reducido) |
| DE-14 | P-22 | Un runner autohospedado en el host objetivo ejecuta `docker compose pull` y `up`, solo desde la rama principal. Se dibuja en la vista física y como proceso, fuera de los 3 días | **Resuelto**, pero `pull` supone un registro de imágenes no decidido (**P-25** nuevo) |
| DE-15 | P-06; P-13 (parcial) | *(2026-12-06)* **Mailpit**, en un contenedor local, simula los sistemas externos: recibe el correo de recuperación de contraseña y las alertas de Alertmanager. Así la demo no depende de internet ni de servicios reales | **Compatible:** `P§7` pide alertas y `R-002` la recuperación de contraseña, sin fijar el canal. P-13 queda reducido a los umbrales y al destino en producción |
| DE-16 | P-21 | *(2026-12-06)* La captura del panel en CI la genera el **renderizador de imágenes de Grafana**, en un contenedor efímero del runner; se adjunta como artefacto y se enlaza en el comentario del PR | **Compatible** con `P§7.5` («enlace o captura del panel») |
| DE-17 | P-25 | *(2026-12-06)* La imagen de la app se publica en el **registro de contenedores de GitHub** (`ghcr.io`), gratuito para imágenes públicas | **Compatible** con `DE-05` (sin servicios adicionales: es parte de GitHub) |
| DE-18 | S-13 | *(2026-12-06)* Alertmanager se levanta también en local, con un perfil de Docker Compose, para demostrar las alertas (CU-38). En producción sigue fuera de los 3 días | **Modifica S-13**, que lo limitaba al entorno objetivo |
| DE-19 | P-07 (parcial) | *(2026-12-06)* Versiones verificadas en sus fuentes oficiales: Laravel 13 sobre PHP 8.4 con PHP-FPM; MongoDB 8.0 con `mongodb/laravel-mongodb` 5.12 o superior y la extensión `mongodb` 2.x; Pest (requiere PHP 8.4) | **Compatible** con `P§6` («Laravel, última versión estable») y RS-04. P-07 queda reducido al servidor web, el puerto y la ruta de métricas |

### f.2 PENDIENTES abiertos

| Id | Pregunta | Afecta a | ¿Bloquea un diagrama? |
|---|---|---|---|
| P-04 | ¿El gerente tiene un listado «mis proyectos» con filtros, además del CMI? | CU-09 | No |
| P-07 | Servidor web delante de PHP-FPM, su puerto y la ruta del endpoint de métricas (las versiones ya están en `DE-19`) | Despliegue | No: los enlaces se rotulan sin puerto |
| P-09 | Transacciones multidocumento (MongoDB en replica set) o escritura sin transacción para aprobar cambios y avanzar de fase | ADR-002, despliegue | No |
| P-10 | Fórmula de EAC y forma de calcular PV y EV | CorteValorGanado | No |
| P-13 | Umbrales de tasa de errores y latencia, y a quién llegan las alertas en producción (en local llegan a Mailpit, `DE-15`) | CU-38 | No |
| P-14 | Escalas de poder/interés y probabilidad/impacto; catálogos de estados de tareas, riesgos e incidentes | Clases | No |
| P-15 | ¿Se permite retroceder de fase con registro (`R-003` «ni retroceder sin un registro»)? | Estados de Proyecto | No: se dibuja sin retroceso |
| P-18 | Origen de los datos de satisfacción del sponsor, capacitación y rotación | Indicador | No |
| P-19 | Dónde se guardan los adjuntos de las evidencias de conformidad (volumen del contenedor o GridFS de MongoDB) | Despliegue, EvidenciaConformidad | No: no se dibuja almacenamiento de archivos |
| P-23 | ¿Aprobadores y Miembros ven el CMI del proyecto? | CU-30, Policies | No: se dibuja solo con Gerente y Superadmin |
| P-24 | ¿Los miembros registran sus propias horas o solo el gerente? | CU-20 | No: se dibuja con el gerente |

### f.3 SUPUESTOS (se confirman o se corrigen)

| Id | Supuesto |
|---|---|
| S-01 | Los nombres de componentes y participantes BCE son lógicos y en español; se sustituyen por los nombres reales de las clases cuando exista código |
| S-02 | Puertos por defecto: MongoDB 27017, Prometheus 9090, Grafana 3000, SonarQube 9000, Alertmanager 9093, Mailpit 1025 (SMTP) y renderizador de imágenes de Grafana 8081. Los de MongoDB, Prometheus y Alertmanager van en los enlaces; los de Grafana y SonarQube, que no reciben enlaces en los diagramas, van en el nombre del nodo en `arquitectura.json` |
| S-03 | Los tipos de atributo son tentativos (MongoDB no impone esquema) |
| S-04 | «Entregable» se separa en **EntregableObligatorio** (requisito para avanzar de fase, `R-003`) y **Entregable** (producto que acepta el cliente, `R-007`) |
| S-05 | La rama de error de ESC-05 (sin línea base aprobada no hay EVM) se deduce de `R-008` («frente a sus líneas base») |
| S-06 | PR-05 (SDD) se incluye en la vista de procesos porque es el proceso de desarrollo que exige el docente |
| S-07 | La cadena de entrega (CU-33 a CU-37, ESC-08) es parte de la arquitectura porque `P§7` y `P§9` exigen su configuración |
| S-08 | CU-16 agrupa los entregables de Planificación para que los diagramas no superen unas 15 formas |
| S-09 | El gerente asigna las membresías (Aprobador, Miembro) de sus proyectos, por «gestionar de forma completa» (`P§2`). El Superadmin crea los usuarios (`R-002`) |
| S-10 | Un usuario puede no tener rol global (sponsor o miembro): solo accede a los proyectos donde tiene membresía |
| S-11 | *(Confirmado como DE-11.)* Quedan **fuera** de los 3 días el Diagrama de Gantt (cronograma como tabla), la exportación a Excel, el despliegue al entorno objetivo y las alertas de producción |
| S-12 | El cliente PHP de Prometheus usa el adaptador de almacenamiento APCu (sin servicio extra) |
| S-13 | *(Modificado por DE-18: también en local, con su perfil.)* Alertmanager solo se levanta en el entorno objetivo (por ejemplo, con un perfil de Docker Compose), porque las alertas son de producción (`P§7`). En local y en CI no hace falta |
| S-14 | El «enlace» al Quality Gate del comentario del PR apunta al informe adjunto como artefacto del job (`DE-12`). Pendiente de confirmar con el docente |
