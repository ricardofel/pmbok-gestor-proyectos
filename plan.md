# Roadmap de especificaciones (SDD + Spec Kit)

Hoja de ruta para construir la aplicación descrita en [`prompt.md`](prompt.md) con **Spec-Driven Development (SDD)** usando **GitHub Spec Kit**. Divide el producto en especificaciones pequeñas e independientes. Cada una recorre el ciclo de Spec Kit y termina en un Pull Request que pasa el pipeline.

> Los comandos corresponden a Spec Kit con Claude Code (`/speckit.*`). Antes de empezar, compruébalos contra la versión instalada (`specify check` y la documentación de `github/spec-kit`).

---

## 1. Ciclo de trabajo por especificación

Cada spec sigue este ciclo, sin saltarse pasos:

| # | Comando | Resultado | Regla |
|---|---|---|---|
| 1 | `/speckit.specify` | `specs/NNN-nombre/spec.md` en la rama `feat/NNN-nombre` (sección 8) | Solo el **qué** y el **por qué** (usuarios, historias, criterios). Sin tecnología. |
| 2 | `/speckit.clarify` | Preguntas resueltas dentro de `spec.md` | Ninguna marca `[NEEDS CLARIFICATION]` puede quedar abierta. |
| 3 | `/speckit.plan` | `plan.md`, `data-model.md`, `contracts/`, `research.md`, `quickstart.md` | Aquí entra el **cómo**: Laravel, MongoDB, etc. Debe respetar la constitución. |
| 4 | `/speckit.checklist` | Checklist de calidad del requisito (UX, seguridad, PMBOK) | Opcional, recomendado en las specs 004 a 010. |
| 5 | `/speckit.tasks` | `tasks.md` con tareas ordenadas; las paralelas se marcan `[P]` | Los tests van antes de la implementación (TDD). |
| 6 | `/speckit.analyze` | Informe de consistencia entre spec, plan y tasks | No se implementa si hay inconsistencias críticas. |
| 7 | `/speckit.implement` | Código, tests y PR | El PR muestra el comentario automático del pipeline y el Quality Gate pasa. |

**Definición de terminado (DoD) de cada spec:** criterios de aceptación cubiertos por tests, cobertura ≥ 80 % en la lógica nueva, Quality Gate de SonarQube en verde, comentario del pipeline publicado en el PR, sin regresiones de accesibilidad y `CLAUDE.md` o el README actualizados si cambió algo relevante.

---

## 2. Preparación (una sola vez)

```bash
# Instalar el CLI de Spec Kit e inicializar el proyecto para Claude Code
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git
specify init . --ai claude
git init   # si aún no es un repositorio
```

### 2.1 Constitución: `/speckit.constitution`

La constitución fija los principios que **todas** las specs y los planes deben cumplir. Prompt sugerido:

```text
/speckit.constitution Crea la constitución del proyecto "Gestor de proyectos de software PMBOK" con estos principios no negociables:

1. Marco PMBOK 7.ª edición: el ciclo de vida del proyecto es Inicio → Planificación → Ejecución → Seguimiento y control → Cierre. Cada entregable se asocia a uno o más de los 8 dominios de desempeño. No se avanza de fase sin los entregables obligatorios y una aprobación registrada.
2. Aislamiento por proyecto y mínimo privilegio: el Superadmin (líder de la PMO) ve todo el portafolio; el Administrador (gerente de proyecto) solo ve y gestiona los proyectos que tiene asignados. Toda acción se autoriza por proyecto y se prueba con tests.
3. Trazabilidad: toda acción relevante queda en una bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo). Las líneas base solo cambian mediante solicitudes de cambio aprobadas.
4. Test-first: los tests se escriben antes de la implementación. La cobertura es ≥ 80 % en la lógica de negocio y en las Policies. Los cálculos de EVM y KPIs se prueban con casos numéricos conocidos.
5. Calidad continua: cada Pull Request ejecuta el pipeline de CI (análisis estático, tests, SonarQube con Quality Gate bloqueante y, cuando exista, monitoreo con Prometheus y Grafana) y publica un comentario automático con los resultados.
6. Usabilidad y accesibilidad: heurísticas de Nielsen, WCAG 2.2 AA, interfaz en español, responsive y navegación guiada por fases.
7. Arquitectura MVC simple en Laravel: Controllers delgados, Policies para la autorización, Form Requests para la validación y Services para la lógica de negocio. MongoDB como base de datos. No añadir dependencias ni capas sin justificarlas en el plan.
8. Specs pequeñas y entregables de forma incremental: cada spec produce valor utilizable y demostrable con datos semilla.
```

---

## 3. Roadmap

### 3.1 Iteraciones

| Iteración | Specs | Resultado demostrable |
|---|---|---|
| **1. MVP** | 000 a 005 | Login por rol, portafolio de proyectos, fase de Inicio completa con su aprobación y CMI básico (proyecto y portafolio). Pipeline de calidad comentando cada PR. |
| **2. Planificar y ejecutar** | 006, 007 | Planificación con líneas base y ejecución con tareas, horas, costos e incidentes. |
| **3. Controlar y cerrar** | 008, 009 | Valor ganado, control de cambios sobre las líneas base y cierre formal del proyecto. |
| **4. Gestión y operación** | 010 a 014 | CMI completo con las 4 perspectivas y exportación, observabilidad en cada PR y en producción, auditoría de UX y accesibilidad, integración final con la demo y, fuera de los 3 días, el despliegue al entorno objetivo. |

### 3.2 Dependencias

```mermaid
flowchart LR
  S000[000 Constitución y Spec Kit] --> S001[001 Base y CI]
  S001 --> S002[002 Usuarios y roles]
  S002 --> S003[003 Portafolio y motor de fases]
  S003 --> S004[004 Fase Inicio]
  S004 --> S005[005 CMI básico]
  S004 --> S006[006 Planificación]
  S006 --> S007[007 Ejecución]
  S007 --> S008[008 Seguimiento y control]
  S008 --> S009[009 Cierre]
  S005 --> S010[010 CMI completo]
  S008 --> S010
  S001 --> S011[011 Observabilidad]
  S003 --> S011
  S009 --> S012[012 UX y accesibilidad]
  S010 --> S012
  S012 --> S013[013 Integración y entrega]
  S011 --> S013
  S011 --> S014[014 Despliegue a producción]
```

### 3.3 Resumen de specs

| ID | Rama | Spec | Iteración | Depende de |
|---|---|---|---|---|
| 000 | `feat/000-constitucion-y-spec-kit` | Constitución y preparación de Spec Kit | 1 | - |
| 001 | `feat/001-base-y-ci` | Base técnica y pipeline de calidad | 1 | 000 |
| 002 | `feat/002-usuarios-roles` | Usuarios, roles, aislamiento y auditoría | 1 | 001 |
| 003 | `feat/003-portafolio-fases` | Portafolio de proyectos y motor de fases | 1 | 002 |
| 004 | `feat/004-fase-inicio` | Fase de Inicio | 1 | 003 |
| 005 | `feat/005-cmi-basico` | CMI básico de proyecto y de portafolio | 1 | 004 |
| 006 | `feat/006-fase-planificacion` | Fase de Planificación y líneas base | 2 | 004 |
| 007 | `feat/007-fase-ejecucion` | Fase de Ejecución | 2 | 006 |
| 008 | `feat/008-seguimiento-control` | Seguimiento, control y cambios | 3 | 007 |
| 009 | `feat/009-fase-cierre` | Fase de Cierre | 3 | 008 |
| 010 | `feat/010-cmi-completo` | CMI completo (Balanced Scorecard) | 4 | 005, 008 |
| 011 | `feat/011-observabilidad` | Monitoreo con Prometheus y Grafana en CI/CD | 4 | 001, 003 |
| 012 | `feat/012-ux-accesibilidad` | Auditoría de UX y accesibilidad | 4 | 009, 010 |
| 013 | `feat/013-integracion-y-entrega` | Integración final, datos de demostración y documentación de entrega | 4 | 011, 012 |
| 014 | `feat/014-despliegue-produccion` | Despliegue al entorno objetivo (fuera de los 3 días) | 4 | 011 |

---

## 4. Detalle de cada spec

Cada bloque incluye un prompt listo para `/speckit.specify`. Como pide Spec Kit, **los prompts describen el qué y el por qué, no la tecnología**; el stack se indica en `/speckit.plan` (sección 5).

### 001 · Base técnica y pipeline de calidad

- **Objetivo:** tener desde el primer PR un esqueleto ejecutable y la retroalimentación automática de calidad exigida en `prompt.md` §7.
- **Incluye:** esqueleto de la aplicación con una página de estado, entorno local reproducible, pipeline de PR (análisis estático, tests con cobertura, SonarQube con Quality Gate bloqueante) y comentario automático en el PR con los resultados.
- **No incluye:** Prometheus y Grafana (spec 011).
- **Criterios clave:** un PR de prueba muestra el comentario con tests, cobertura y el estado del Quality Gate con su enlace; si el Quality Gate falla, el merge queda bloqueado.

```text
/speckit.specify Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado.
```

### 002 · Usuarios, roles, aislamiento y auditoría

- **Objetivo:** implementar los dos roles y la regla de que cada gerente solo accede a sus proyectos.
- **Incluye:** inicio de sesión y recuperación de contraseña; gestión de usuarios por el Superadmin (crear, desactivar, asignar rol); bitácora de auditoría consultable por el Superadmin.
- **Criterios clave:** un gerente que intenta acceder a un proyecto ajeno recibe acceso denegado (test); cada alta, baja o cambio de rol queda en la auditoría.

```text
/speckit.specify Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin.
```

### 003 · Portafolio de proyectos y motor de fases

- **Objetivo:** dar de alta los proyectos y crear el mecanismo genérico de fases con aprobación de paso, que reutilizarán las specs 004 a 009.
- **Incluye:** alta y edición de proyectos por el Superadmin, asignación de gerente, listado del portafolio con filtros, las 5 fases en orden, una lista configurable de entregables obligatorios por fase, la solicitud y el registro de la aprobación de paso de fase, y un indicador de progreso del ciclo de vida.
- **Criterios clave:** no se puede avanzar de fase con entregables obligatorios pendientes; la aprobación guarda la fecha, el responsable y un comentario; no se puede saltar ni retroceder de fase sin un registro.

```text
/speckit.specify El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar.
```

### 004 · Fase de Inicio

- **Objetivo:** cubrir los entregables de Inicio (dominios de desempeño **Interesados** y **Enfoque de desarrollo y ciclo de vida**).
- **Incluye:** acta de constitución, registro de interesados con su matriz de poder e interés, y la aprobación del sponsor.
- **Criterios clave:** con el acta aprobada y al menos un interesado registrado, la fase cumple sus entregables obligatorios; los cambios en el acta se auditan.

```text
/speckit.specify En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación.
```

### 005 · CMI básico (cierre del MVP)

- **Objetivo:** mostrar desde el MVP un cuadro de mando por proyecto y uno del portafolio con los datos disponibles hasta ese momento.
- **Incluye:** CMI de proyecto (fase actual, días en la fase, entregables completos o pendientes, salud general) y CMI de portafolio (proyectos por fase y por gerente, proyectos con alertas, acceso al detalle de cada proyecto).
- **Criterios clave:** cada rol ve solo su CMI; los datos coinciden con los registros; el semáforo usa umbrales por defecto.

```text
/speckit.specify Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol.
```

### 006 · Fase de Planificación y líneas base

- **Objetivo:** cubrir la Planificación (dominios **Planificación**, **Equipo** e **Incertidumbre**) y fijar las líneas base de alcance, cronograma y costo.
- **Incluye:** elección del enfoque (predictivo, ágil o híbrido); EDT/WBS o backlog según el enfoque; cronograma con hitos en vista Gantt; presupuesto por partidas; matriz RACI; registro de riesgos; plan de comunicaciones; criterios de calidad y de aceptación; aprobación y congelación de las líneas base.
- **Criterios clave:** después de aprobadas, las líneas base no se pueden editar directamente (solo mediante cambios, en la spec 008); el registro de riesgos calcula la severidad (probabilidad × impacto).

```text
/speckit.specify En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas.
```

### 007 · Fase de Ejecución

- **Objetivo:** registrar el trabajo real (dominios **Trabajo del proyecto**, **Entrega** y **Equipo**).
- **Incluye:** tareas vinculadas al cronograma o al backlog en vista Kanban, registro de horas y costos reales, registro de incidentes y entrega de entregables con aceptación del cliente.
- **Criterios clave:** el avance real y el costo real (AC) quedan disponibles para el cálculo de valor ganado; un entregable rechazado vuelve a trabajo con un motivo.

```text
/speckit.specify En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base.
```

### 008 · Seguimiento, control y cambios

- **Objetivo:** medir el desempeño frente a las líneas base (dominios **Medición** e **Incertidumbre**) y gobernar los cambios.
- **Incluye:** valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) con fecha de corte; semáforos con umbrales; solicitudes de cambio con análisis de impacto y aprobación, que generan una nueva versión de la línea base; seguimiento de riesgos (estado, disparadores, riesgos materializados); lecciones aprendidas en curso.
- **Criterios clave:** el cálculo de EVM se valida con tests sobre casos numéricos conocidos; una solicitud de cambio aprobada crea una nueva versión de la línea base y conserva el historial.

```text
/speckit.specify Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen.
```

### 009 · Fase de Cierre

- **Objetivo:** cerrar formalmente el proyecto (dominios **Entrega** y **Medición**).
- **Incluye:** comprobación de que todos los entregables están aceptados, informe final comparado con las líneas base, lecciones aprendidas consolidadas, aprobación del cierre y archivo del proyecto en solo lectura.
- **Criterios clave:** no se puede cerrar con entregables sin aceptar ni con cambios pendientes; un proyecto cerrado no admite ediciones pero sigue consultable y cuenta en el CMI del portafolio.

```text
/speckit.specify Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio.
```

### 010 · CMI completo (Balanced Scorecard)

- **Objetivo:** completar los cuadros de mando de `prompt.md` §4.
- **Incluye:** las 4 perspectivas (financiera, cliente e interesados, procesos internos, aprendizaje y crecimiento) con KPIs, metas y umbrales configurables por el Superadmin; tendencias en el tiempo; ranking de salud del portafolio; presupuesto total frente al ejecutado; exportación a PDF y Excel.
- **Criterios clave:** los KPIs coinciden con los cálculos de la spec 008; un cambio de umbral se refleja en los semáforos; los archivos exportados contienen los mismos datos que se ven en pantalla.

```text
/speckit.specify Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel.
```

### 011 · Observabilidad en CI/CD

- **Objetivo:** cumplir `prompt.md` §7.4 y §7.5: métricas de Prometheus y Grafana visibles en cada PR, y monitoreo en producción.
- **Incluye:** exposición de métricas de la aplicación, entorno efímero por PR, prueba de carga corta, panel de Grafana versionado, ampliación del comentario del PR con las métricas, y alertas básicas en producción.
- **Criterios clave:** el comentario del PR incluye la latencia p95, la tasa de errores, las peticiones por segundo y la memoria, más el enlace o la captura del panel; una alerta se dispara ante una tasa de errores por encima del umbral.

```text
/speckit.specify Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos.
```

### 012 · Auditoría de UX y accesibilidad

- **Objetivo:** cerrar los criterios de aceptación transversales de usabilidad y accesibilidad de `prompt.md` §5.
- **Incluye:** auditoría con las heurísticas de Nielsen y WCAG 2.2 AA y la corrección de lo encontrado en todas las vistas.
- **No incluye:** datos de demostración ni documentación de entrega (spec 013).
- **Criterios clave:** sin errores críticos en la revisión automática de accesibilidad; navegación completa por teclado con foco visible.

```text
/speckit.specify Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos).
```

### 013 · Integración final, datos de demostración y documentación de entrega

- **Objetivo:** dejar la entrega lista para la defensa (`prompt.md` §8 y §9), comprobando que todas las specs funcionan juntas.
- **Incluye:** datos semilla de demostración (1 Superadmin, 3 gerentes y 5 proyectos en distintas fases y estados de salud), prueba de integración del recorrido completo, README final, guía de uso por rol y enlace a la arquitectura de `docs/` (ya hecha).
- **Criterios clave:** la demo se levanta con un comando y muestra todos los estados; el README explica instalación, arquitectura y modelo de datos remitiendo a `docs/`.

```text
/speckit.specify Antes de la entrega final necesitamos datos de demostración con un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, una prueba que recorra el ciclo de vida completo de un proyecto de principio a fin, una guía breve de uso para cada rol y la documentación de instalación que remita a la arquitectura ya documentada.
```

### 014 · Despliegue al entorno objetivo (fuera de los 3 días)

- **Objetivo:** desplegar automáticamente a producción desde la rama principal (`DE-06`, `DE-14`, proceso PR-06).
- **Incluye:** runner autohospedado en el host de producción, workflow que construye la imagen y ejecuta `docker compose pull` y `up` solo al integrar en `main`, y actualización de paneles y reglas de alerta.
- **Criterios clave:** un merge a `main` deja la versión nueva en marcha en el host; un push a otra rama no despliega.

```text
/speckit.specify Como equipo necesitamos que cada integración en la rama principal se despliegue sola en el servidor de producción: se construye la imagen de la aplicación, el servidor descarga las imágenes nuevas, reinicia los servicios y actualiza los paneles y las reglas de alerta. Ninguna otra rama debe desplegar.
```

---

## 5. Prompt base para `/speckit.plan`

Se reutiliza en cada spec añadiendo al final las decisiones técnicas propias de esa spec:

```text
/speckit.plan Stack: Laravel (última versión estable) con arquitectura MVC: Controllers delgados, Policies para la autorización por proyecto, Form Requests para la validación y Services para la lógica de negocio. Vistas Blade con Tailwind CSS y una librería de gráficos en JavaScript para los cuadros de mando. Base de datos MongoDB con el paquete oficial mongodb/laravel-mongodb: documenta en data-model.md qué se embebe y qué se referencia, y los índices. Tests con Pest o PHPUnit escritos antes de la implementación, con cobertura ≥ 80 % en Services y Policies. Entorno local con Docker Compose. CI en GitHub Actions con Pint, Larastan, tests con cobertura, SonarQube con Quality Gate bloqueante y comentario automático en el PR. Interfaz en español, WCAG 2.2 AA.
```

## 6. Apoyo de las skills instaladas

| Momento | Skill | Uso |
|---|---|---|
| `/speckit.specify` y `/speckit.clarify` (004 a 010) | `pmbok-project-management` | Validar entregables, terminología y dominios de la 7.ª edición. |
| `/speckit.plan` (001, 003, 008, 011) | `senior-architect` | Decisiones de arquitectura, modelo de datos en MongoDB y ADRs. |
| `/speckit.implement` (vistas de todas las specs, 012) | `modern-web-guidance` | Formularios, diálogos, tablas, accesibilidad y rendimiento web. |

---

## 7. Fichas de las specs y reparto del trabajo

Las fichas concretan cada spec de la sección 4 contra la arquitectura de `docs/`:
- los casos de uso (CU-xx) salen de `docs/arquitectura.json`;
- los componentes se nombran con su id del JSON;
- los requisitos (`P§n`, `R-NNN`, `DE-xx`) se citan como en `docs/decisiones-arquitectonicas.md`.

No hay un `requisitos.md`: los requisitos están en `prompt.md` y en la sección 4 de este plan. Cada spec se refina después con `/speckit.specify` y `/speckit.clarify`, como indica la sección 1.

**Estimación:**

| Tamaño | Puntos | Esfuerzo orientativo |
|---|---|---|
| S | 1 | hasta 1 día-persona |
| M | 2 | 2 o 3 días-persona |
| L | 3 | 4 o 5 días-persona |

### 7.1 Trabajo ya hecho (Ricardo Espinosa)

Ricardo ya hizo toda la arquitectura, así que su carga en las specs es ligera:
- `docs/decisiones-arquitectonicas.md`: contexto, requisitos, ADR, procesos, pendientes y supuestos.
- `docs/arquitectura.json`: la especificación, que es la fuente única de los diagramas.
- Los 35 diagramas UML 4+1 en draw.io con sus PNG: clases, estados, actividades, componentes, despliegue, casos de uso y secuencias BCE.
- La generación de diagramas: skill drawio-uml, librería y generadores en `docs/herramientas/`, con la comprobación de fidelidad.
- La documentación de `docs/` (README e INDICE) y la organización del repositorio.

### 7.2 Fichas

#### 000 · Constitución y preparación de Spec Kit (S · Ricardo)
- **Objetivo:** dejar Spec Kit listo para que Erick y Daniel arranquen sus specs el primer día.
- **Alcance:**
  - **Entra:** `specify init`, la constitución de la sección 2.1 y la comprobación de `/speckit.*` con la versión instalada.
  - **No entra:** ninguna funcionalidad.
- **Cubre:** `R§1`, `R§2`, `C-1` a `C-8`.
- **Componentes:** ninguno.
- **Aceptación:**
  - existe `.specify/memory/constitution.md` con los 8 principios;
  - `specify check` pasa;
  - un `/speckit.specify` de prueba crea la carpeta de la spec.
- **Dependencias:** ninguna.

#### 001 · Base técnica y pipeline de calidad (M · Erick)
- **Objetivo:** esqueleto ejecutable y feedback de calidad desde el primer PR.
- **Alcance:**
  - **Entra:** proyecto Laravel con página de estado, Docker Compose local (app, mongodb y sonarqube), workflow de PR (Pint, Larastan, Pest con cobertura, SonarQube con Quality Gate) y comentario automático en el PR.
  - **No entra:** Prometheus ni Grafana (spec 011).
- **Cubre:** CU-33, CU-34, CU-36; `R-001`, `P§7`, `DE-05`, `DE-12`.
- **Componentes:** `gha`, `analisis-estatico`, `pruebas`, `sonarqube-c`, `controladores`, `vistas-blade`, `modelos`, `mongodb`.
- **Aceptación:**
  - `docker compose up` levanta la app y la página de estado responde;
  - un PR de prueba recibe el comentario con tests, cobertura y estado del Quality Gate con su enlace;
  - un Quality Gate en rojo bloquea el merge.
- **Dependencias:** 000.

#### 002 · Usuarios, roles, aislamiento y auditoría (M · Erick)
- **Objetivo:** acceso con roles globales y por proyecto, aislamiento entre proyectos y bitácora.
- **Alcance:**
  - **Entra:** inicio de sesión, recuperación de contraseña, gestión de usuarios por el Superadmin, Policies por proyecto y bitácora consultable.
  - **No entra:** membresías de un proyecto concreto (spec 003).
- **Cubre:** CU-01, CU-02, CU-03, CU-04; `R-002`, `DE-01` a `DE-03`.
- **Componentes:** `autenticacion`, `policies`, `form-requests`, `controladores`, `svc-auditoria`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - un gerente que abre un proyecto ajeno recibe 403 (test);
  - alta, baja y cambio de rol quedan en la bitácora con el valor anterior y el nuevo;
  - el enlace de recuperación de contraseña caduca.
- **Dependencias:** 001.

#### 003 · Portafolio de proyectos y motor de fases (L · Erick)
- **Objetivo:** alta de proyectos y mecanismo genérico de fases con aprobación.
- **Alcance:**
  - **Entra:** alta y edición de proyectos, asignación de gerente, membresías (Aprobador y Miembro), portafolio con filtros, entregables obligatorios configurables, y propuesta y aprobación de avance de fase.
  - **No entra:** los entregables concretos de cada fase (specs 004 a 009).
- **Cubre:** CU-05, CU-07, CU-08, CU-09, CU-39, CU-10, CU-11, CU-12; `R-003`, `DE-01`; proceso PR-01; escenario ESC-03.
- **Componentes:** `svc-fases`, `svc-auditoria`, `policies`, `controladores`, `form-requests`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - no se avanza de fase con entregables obligatorios pendientes;
  - la aprobación guarda fecha, Aprobador y comentario;
  - no se salta ni se retrocede de fase sin un registro;
  - el portafolio filtra por fase, gerente y estado.
- **Dependencias:** 002.

#### 004 · Fase de Inicio (M · Daniel)
- **Objetivo:** entregables de Inicio (dominios Interesados y Enfoque de desarrollo).
- **Alcance:**
  - **Entra:** acta de constitución, registro de interesados con matriz de poder e interés, y aprobación del acta por el sponsor (Aprobador).
  - **No entra:** planificación.
- **Cubre:** CU-13, CU-14, CU-15; `R-004`, `DE-02`; escenario ESC-04.
- **Componentes:** `controladores`, `form-requests`, `svc-fases`, `svc-auditoria`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - con el acta aprobada y al menos un interesado, Inicio cumple sus obligatorios;
  - cada cambio del acta se audita con el valor anterior y el nuevo;
  - un acta con datos inválidos muestra los errores por campo.
- **Dependencias:** 003.

#### 005 · CMI básico de proyecto y de portafolio (M · Erick)
- **Objetivo:** cuadros de mando desde el MVP.
- **Alcance:**
  - **Entra:** CMI de proyecto (fase, días en la fase, entregables y semáforo de salud) y CMI de portafolio (por fase y por gerente, alertas y acceso al detalle).
  - **No entra:** las 4 perspectivas ni la exportación (spec 010).
- **Cubre:** CU-30, CU-31 (versión básica); `R-005`, `DE-08`; escenario ESC-02.
- **Componentes:** `svc-indicadores`, `graficas-cmi`, `policies`, `controladores`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - cada rol ve solo los cuadros que le corresponden (test 403);
  - los datos coinciden con los registros;
  - el semáforo usa los umbrales por defecto.
- **Dependencias:** 003 (y los datos de 004 para la demo).

#### 006 · Fase de Planificación y líneas base (L · Daniel)
- **Objetivo:** planificación (dominios Planificación, Equipo e Incertidumbre) y congelación de líneas base.
- **Alcance:**
  - **Entra:** enfoque de desarrollo, EDT o backlog, cronograma con hitos, presupuesto por partidas, RACI, riesgos con severidad, plan de comunicaciones, criterios de calidad, y propuesta y aprobación de líneas base.
  - **No entra:** la vista Gantt (fuera de los 3 días, `DE-11`) ni los cambios sobre líneas base (008).
- **Cubre:** CU-16, CU-17, CU-41, CU-18; `R-006`.
- **Componentes:** `svc-lineas-base`, `svc-auditoria`, `controladores`, `form-requests`, `modelos`, `vistas-blade`; `diagrama-gantt` opcional.
- **Aceptación:**
  - tras aprobarse, las líneas base no se editan directamente;
  - la severidad de un riesgo es probabilidad × impacto (test);
  - la aprobación de líneas base queda auditada.
- **Dependencias:** 004.

#### 007 · Fase de Ejecución (L · Daniel)
- **Objetivo:** registrar el trabajo real (dominios Trabajo del proyecto, Entrega y Equipo).
- **Alcance:**
  - **Entra:** tareas en tablero Kanban, actualización de las tareas propias por el Miembro, horas y costos reales, incidentes, y entrega de entregables con conformidad del cliente.
  - **No entra:** el cálculo de valor ganado (008).
- **Cubre:** CU-19, CU-40, CU-20, CU-21, CU-22, CU-23; `R-007`, `DE-02`, `DE-03`; proceso PR-03.
- **Componentes:** `tablero-kanban`, `controladores`, `form-requests`, `policies`, `svc-auditoria`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - un Miembro solo modifica sus tareas;
  - el costo real (AC) queda disponible por fecha;
  - un entregable rechazado vuelve a «En trabajo» con su motivo.
- **Dependencias:** 006.

#### 008 · Seguimiento, control y cambios (L · Daniel)
- **Objetivo:** medir el desempeño (dominios Medición e Incertidumbre) y gobernar los cambios.
- **Alcance:**
  - **Entra:** valor ganado con fecha de corte y semáforos, solicitudes de cambio con impacto y aprobación que versionan la línea base, seguimiento de riesgos y lecciones aprendidas.
  - **No entra:** el cierre (009).
- **Cubre:** CU-24, CU-25, CU-26, CU-27; `R-008`, `DE-01`; proceso PR-02; escenarios ESC-05 y ESC-06.
- **Componentes:** `svc-evm`, `svc-lineas-base`, `svc-indicadores`, `svc-auditoria`, `controladores`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC cuadran con casos numéricos conocidos (tests);
  - un cambio aprobado crea una nueva versión de la línea base y conserva el historial;
  - un cambio rechazado guarda el motivo.
- **Dependencias:** 007.

#### 009 · Fase de Cierre (M · Daniel)
- **Objetivo:** cierre formal (dominios Entrega y Medición).
- **Alcance:**
  - **Entra:** verificación de entregables aceptados y sin cambios pendientes, informe final frente a líneas base, lecciones consolidadas, aprobación del cierre y archivo en solo lectura.
  - **No entra:** la exportación del informe a Excel.
- **Cubre:** CU-28, CU-29; `R-009`; escenario ESC-07.
- **Componentes:** `svc-fases`, `svc-evm`, `svc-auditoria`, `controladores`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - no se cierra con entregables sin aceptar ni con cambios pendientes (test);
  - un proyecto archivado rechaza ediciones y sigue visible en el portafolio.
- **Dependencias:** 008.

#### 010 · CMI completo y exportación (L · Erick)
- **Objetivo:** Balanced Scorecard completo de `prompt.md` §4.
- **Alcance:**
  - **Entra:** las 4 perspectivas con KPIs, metas y umbrales configurables, tendencias, ranking de salud, presupuesto total frente al ejecutado, y exportación a PDF.
  - **No entra:** la exportación a Excel (fuera de los 3 días, `DE-11`).
- **Cubre:** CU-06, CU-30, CU-31, CU-32; `R-010`.
- **Componentes:** `svc-indicadores`, `svc-exportacion`, `generador-pdf`, `graficas-cmi`, `controladores`, `modelos`, `vistas-blade`; `generador-excel` opcional.
- **Aceptación:**
  - los KPIs coinciden con los cálculos de 008;
  - un cambio de umbral se refleja en los semáforos;
  - el PDF contiene los mismos datos que la pantalla.
- **Dependencias:** 005, 008.

#### 011 · Observabilidad en CI/CD (L · Erick)
- **Objetivo:** métricas de Prometheus y Grafana en cada PR (`prompt.md` §7.4 y §7.5).
- **Alcance:**
  - **Entra:** exportador de métricas en la app, entorno efímero por PR, prueba de carga con k6, panel de Grafana versionado, y comentario del PR ampliado con p95, errores, peticiones por segundo y memoria.
  - **No entra:** alertas ni despliegue en producción (014).
- **Cubre:** CU-35, CU-36; `R-011`, `DE-05`; proceso PR-04; escenario ESC-08.
- **Componentes:** `exportador-metricas`, `prometheus-c`, `grafana-c`, `prueba-carga`, `gha`.
- **Aceptación:**
  - el comentario del PR incluye las 4 métricas y la captura o el enlace del panel;
  - el panel de Grafana se carga desde el repositorio.
- **Dependencias:** 001, 003.

#### 012 · Auditoría de UX y accesibilidad (M · Daniel)
- **Objetivo:** usabilidad y accesibilidad de `prompt.md` §5.
- **Alcance:**
  - **Entra:** heurísticas de Nielsen, WCAG 2.2 AA y las correcciones en todas las vistas.
  - **No entra:** demo ni documentación (013).
- **Cubre:** `P§5`, `R-012`.
- **Componentes:** `vistas-blade`, `graficas-cmi`, `tablero-kanban`.
- **Aceptación:**
  - 0 errores críticos en la revisión automática de accesibilidad;
  - todo se recorre con el teclado y con el foco visible;
  - hay estados vacíos y mensajes de error en español.
- **Dependencias:** 009, 010.

#### 013 · Integración final, datos de demostración y documentación de entrega (M · Ricardo)
- **Objetivo:** comprobar que todo funciona junto y dejar la entrega lista.
- **Alcance:**
  - **Entra:** datos semilla de demostración, test de recorrido completo (de Inicio a Cierre), README final, guía de uso por rol y enlace a `docs/`.
  - **No entra:** cambios de arquitectura.
- **Cubre:** `P§8`, `P§9`, `R-012`.
- **Componentes:** todos, solo para integrarlos (sin componentes nuevos).
- **Aceptación:**
  - la demo se levanta con un comando y muestra proyectos en las 5 fases y con distintos estados de salud;
  - el test de recorrido completo pasa en CI.
- **Dependencias:** 011, 012.

#### 014 · Despliegue al entorno objetivo (M · Erick · fuera de los 3 días)
- **Objetivo:** despliegue automático a producción desde `main`.
- **Alcance:**
  - **Entra:** runner autohospedado, workflow de despliegue (proceso PR-06), Alertmanager con reglas básicas.
  - **No entra:** alta disponibilidad ni nube (`DE-06`).
- **Cubre:** CU-37, CU-38; `DE-06`, `DE-13`, `DE-14`.
- **Componentes:** `gha`, `prometheus-c`, `grafana-c`, `alertmanager-c`.
- **Aceptación:**
  - un merge a `main` despliega la versión nueva;
  - otra rama no despliega;
  - una tasa de errores por encima del umbral dispara una alerta.
- **Dependencias:** 011.

### 7.3 Reparto

El reparto agrupa bloques coherentes para que Erick y Daniel trabajen en paralelo:

- **Erick: plataforma y capas transversales.** Base y CI, acceso, motor de fases, cuadros de mando, observabilidad y despliegue. Toca sobre todo HTTP, autorización, `svc-fases`, `svc-indicadores`, exportación y la cadena de calidad.
- **Daniel: el ciclo de vida PMBOK.** Las fases de Inicio a Cierre y la auditoría de UX. Toca sobre todo `svc-lineas-base`, `svc-evm`, el tablero Kanban y las vistas de cada fase.

| Persona | Specs | Puntos | Tamaño total |
|---|---|---|---|
| Ricardo Espinosa | 000 (S), 013 (M) | 3 | Ligero. Además, ya hizo toda la arquitectura (7.1) |
| Erick Rodas | 001 (M), 002 (M), 003 (L), 005 (M), 010 (L), 011 (L) y 014 (M, fuera de los 3 días) | 15 + 2 | 4 M + 3 L |
| Daniel Campoverde | 004 (M), 006 (L), 007 (L), 008 (L), 009 (M), 012 (M) | 15 | 3 M + 3 L |

**Dependencias cruzadas, pocas y conocidas:**
- 003 (Erick) desbloquea 004 (Daniel).
- 008 (Daniel) desbloquea 010 (Erick).
- 012 (Daniel) y 011 (Erick) desbloquean 013 (Ricardo).

Mientras una dependencia no se fusiona, quien espera avanza en `/speckit.specify`, `/speckit.clarify` y `/speckit.plan`, que no necesitan el código de la otra spec.

### 7.4 Issues

Cada spec tiene un issue en GitHub asignado a su responsable:

| Spec | Responsable | Issue |
|---|---|---|
| 000 | Ricardo Espinosa (`ricardofel`) | [#4](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/4) |
| 001 | Erick Rodas (`ericroco`) | [#5](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/5) |
| 002 | Erick Rodas (`ericroco`) | [#6](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/6) |
| 003 | Erick Rodas (`ericroco`) | [#7](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/7) |
| 004 | Daniel Campoverde (`Dacampoverde11`) | [#8](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/8) |
| 005 | Erick Rodas (`ericroco`) | [#9](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/9) |
| 006 | Daniel Campoverde (`Dacampoverde11`) | [#10](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/10) |
| 007 | Daniel Campoverde (`Dacampoverde11`) | [#11](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/11) |
| 008 | Daniel Campoverde (`Dacampoverde11`) | [#12](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/12) |
| 009 | Daniel Campoverde (`Dacampoverde11`) | [#13](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/13) |
| 010 | Erick Rodas (`ericroco`) | [#14](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/14) |
| 011 | Erick Rodas (`ericroco`) | [#15](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/15) |
| 012 | Daniel Campoverde (`Dacampoverde11`) | [#16](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/16) |
| 013 | Ricardo Espinosa (`ricardofel`) | [#17](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/17) |
| 014 | Erick Rodas (`ericroco`) | [#18](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/18) |

---

## 8. Flujo de trabajo

1. **Una rama por spec**, desde `main` actualizado, con el patrón `feat/<id-de-la-spec>-<descripcion-corta>` (por ejemplo `feat/004-fase-inicio`). Si la versión instalada de Spec Kit exige su propio nombre de rama, se comprueba como indica la sección 1 antes de empezar.
2. **Commits claros en español**, en modo imperativo y de un solo tema (por ejemplo `Añade la Policy de acceso por proyecto`). Nada de commits del tipo "cambios" o "wip" en el PR final.
3. **Un PR por spec**, que se rellena con la plantilla `.github/pull_request_template.md`. Lleva qué cambia y por qué, el enlace al issue (`Closes #N`) y los criterios de aceptación de la ficha marcados uno a uno.
4. **Revisión obligatoria** de al menos otra persona del equipo antes de fusionar. El pipeline (tests, cobertura y Quality Gate) debe estar en verde.
5. **A `main` solo se llega por PR.** Nadie hace push directo a `main` ni fusiona su propio PR sin revisión.
6. **`docs/` solo cambia en PRs de documentación.** Una spec que cambie la arquitectura actualiza primero `docs/arquitectura.json` y `docs/decisiones-arquitectonicas.md` y luego regenera con `python docs/herramientas/construir.py`, que debe dejar 0 FALLO y 0 AVISO. Un conflicto en un PNG se resuelve regenerando, no a mano (ver `CLAUDE.md`).
