# Roadmap de especificaciones (SDD + Spec Kit)

Hoja de ruta para construir la aplicación descrita en [`prompt.md`](prompt.md) con **Spec-Driven Development (SDD)** usando **GitHub Spec Kit**. Divide el producto en especificaciones pequeñas e independientes. Cada una recorre el ciclo de Spec Kit y termina en un Pull Request que pasa el pipeline.

> Los comandos corresponden a Spec Kit 1.4.8 con Claude Code, comprobados en la spec 000: se instalan como skills en `.claude/skills/speckit-*/` y se invocan con guion (`/speckit-specify`, `/speckit-plan`, etc.). Si se actualiza Spec Kit, se vuelve a comprobar con `specify check` y la documentación de `github/spec-kit`.

---

## 1. Ciclo de trabajo por especificación

Cada spec sigue este ciclo, sin saltarse pasos:

| # | Comando | Resultado | Regla |
|---|---|---|---|
| 1 | `/speckit-specify` | `specs/NNN-nombre/spec.md` en la rama `feat/NNN-nombre` (sección 8) | Solo el **qué** y el **por qué** (usuarios, historias, criterios). Sin tecnología. |
| 2 | `/speckit-clarify` | Preguntas resueltas dentro de `spec.md` | Ninguna marca `[NEEDS CLARIFICATION]` puede quedar abierta. |
| 3 | `/speckit-plan` | `plan.md`, `data-model.md`, `contracts/`, `research.md`, `quickstart.md` | Aquí entra el **cómo**: Laravel, MongoDB, etc. Debe respetar la constitución. |
| 4 | `/speckit-checklist` | Checklist de calidad del requisito (UX, seguridad, PMBOK) | Opcional, recomendado en las specs 004 a 010. |
| 5 | `/speckit-tasks` | `tasks.md` con tareas ordenadas; las paralelas se marcan `[P]` | Los tests van antes de la implementación (TDD). |
| 6 | `/speckit-analyze` | Informe de consistencia entre spec, plan y tasks | No se implementa si hay inconsistencias críticas. |
| 7 | `/speckit-implement` | Código, tests y PR | El PR muestra el comentario automático del pipeline y el Quality Gate pasa. |

**Definición de terminado (DoD) de cada spec:** criterios de aceptación cubiertos por tests, cobertura ≥ 80 % en la lógica nueva, Quality Gate de SonarQube en verde, comentario del pipeline publicado en el PR, sin regresiones de accesibilidad y `CLAUDE.md` o el README actualizados si cambió algo relevante.

---

## 2. Preparación (una sola vez)

Hecha en la spec 000. Cada integrante solo necesita instalar el CLI, con la misma versión fijada:

```bash
# Instalar el CLI de Spec Kit (versión fijada) y comprobarlo
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git@v1.4.8
specify check
```

Lo que ya está en el repositorio (no hay que repetirlo):
- `specify init --here --force --non-interactive --integration claude --script py`: crea `.specify/` (plantillas, scripts en Python para que funcionen igual en Windows, macOS y Linux) y las skills `/speckit-*` en `.claude/skills/`.
- La constitución en `.specify/memory/constitution.md` (sección 2.1).

Detalles de esta versión de Spec Kit:
- **Ramas:** Spec Kit ya no crea ramas (es una extensión opcional que no se instala). Cada persona crea su rama `feat/NNN-nombre` a mano, como indica la sección 8, antes de `/speckit-specify`.
- **Número de la carpeta:** por defecto `/speckit-specify` numera `specs/` en orden de llegada, que no coincide con el id de la spec si se hacen en otro orden. Hay que indicarle la carpeta en el mensaje, por ejemplo `SPECIFY_FEATURE_DIRECTORY=specs/004-fase-inicio`, para que coincida con la ficha.
- **Puntero local:** `.specify/feature.json` guarda la spec activa de cada checkout y no se versiona.

### 2.1 Constitución: `/speckit-constitution`

La constitución fija los principios que **todas** las specs y los planes deben cumplir. Ya está ratificada (versión 1.0.0, spec 000) en `.specify/memory/constitution.md`, que añade al prompt original las decisiones de la sección 12 (stack verificado, niveles y frontend). Prompt de origen:

```text
/speckit-constitution Crea la constitución del proyecto "Gestor de proyectos de software PMBOK" con estos principios no negociables:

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

## 3. Roadmap por niveles y dependencias

El trabajo se ordena por **niveles** y por **dependencias**, no por fechas. Los niveles son **orden de trabajo, no descarte**: se implementa todo lo que está en la arquitectura de `docs/`. Si falta tiempo, se sacrifica de abajo hacia arriba (sección 3.6).

> **Recorte del 2026-12-07:** la sección 3.7 manda sobre las olas (3.3), la factibilidad (3.5), lo que cae primero (3.6), las fichas (7.2) y el reparto (7.3).

### 3.1 Niveles

| Nivel | Qué entra | Specs |
|---|---|---|
| **1. Recorrido principal** | El recorrido de punta a punta con los casos de uso dentro de alcance: acceso por rol, portafolio, las 5 fases con sus aprobaciones, valor ganado, cambios, cierre y CMI básico. Backend sólido (reglas de negocio, validaciones, persistencia, autenticación) e interfaz decente, fiable en una demo en vivo. | 000, 001, 002, 003, 004, 005, 006, 007, 008, 009, 017, 018 |
| **2. Infraestructura y cadena de calidad** | Todo lo que respalda la arquitectura: arranque de todo con `docker compose up`, datos de demostración y usuarios de prueba, CI en verde con SonarQube, Prometheus, Grafana, alertas y prueba de carga, tal como los define `docs/arquitectura.json`. También el resto de casos de uso dentro de alcance que no son del recorrido (CMI completo y exportación). | 010, 011, 013, 015, 016, 019 |
| **3. Lo marcado para el final y los refinamientos** | Lo que el JSON marca «fuera de los 3 días» y que no se sube de nivel (Gantt, exportación a Excel, despliegue al entorno objetivo con runner autohospedado) y los refinamientos: auditoría WCAG 2.2 AA, pixel perfecto, animaciones, modo oscuro, internacionalización, responsividad fina y pantallas que no salen en la demo. | 012, 014; dentro de 006 el Gantt y dentro de 010 el Excel |

Las alertas (CU-38, `alertmanager-c`) también están marcadas «fuera de los 3 días» en el JSON, pero van al Nivel 2 porque el alcance de la entrega las incluye en la cadena de calidad (decisión D2, sección 12.2).

### 3.2 Dependencias

```mermaid
flowchart LR
  S000[000 Constitución y Spec Kit] --> S001[001 Base de la aplicación]
  S015[015 Infraestructura Docker Compose]
  S001 --> S002[002 Usuarios y roles]
  S001 --> S016[016 Workflow de CI]
  S015 --> S016
  S001 --> S017[017 Base visual]
  S002 --> S003[003 Portafolio y motor de fases]
  S003 --> S004[004 Fase Inicio]
  S003 --> S005[005 CMI básico]
  S004 --> S006[006 Planificación]
  S006 --> S007[007 Ejecución]
  S007 --> S008[008 Seguimiento y control]
  S008 --> S009[009 Cierre]
  S005 --> S010[010 CMI completo]
  S008 --> S010
  S003 --> S011[011 Observabilidad]
  S016 --> S011
  S011 --> S019[019 Alertas]
  S015 --> S019
  S017 --> S018[018 Pantallas de la demo]
  S009 --> S018
  S009 --> S013[013 Integración y demo]
  S011 --> S013
  S016 --> S013
  S018 --> S013
  S018 --> S012[012 Auditoría WCAG]
  S016 --> S014[014 Despliegue a producción]
  S019 --> S014
```

### 3.3 Olas de trabajo

Cada ola agrupa lo que puede ir en paralelo. Una ola empieza cuando se fusiona lo que indica la última columna. Mientras espera, cada persona adelanta `/speckit-specify`, `/speckit-clarify` y `/speckit-plan` de su siguiente spec, que no necesitan el código de las otras.

| Ola | Erick | Daniel | Ricardo | Espera a |
|---|---|---|---|---|
| 1 | 001 Base de la aplicación | 015 Infraestructura Docker Compose | 000 Constitución y Spec Kit | - |
| 2 | 002 Usuarios y roles | 016 Workflow de CI | - | 001 (y 015 para 016) |
| 3 | 003 Portafolio y motor de fases | 017 Base visual | - | 002 / 001 |
| 4 | 005 CMI básico | 004 Fase de Inicio | - | 003 |
| 5 | 011 Observabilidad | 006 Planificación | - | 003 y 016 / 004 |
| 6 | 018 Pantallas de la demo (las ya fusionadas) | 007 Ejecución | - | 017 / 006 |
| 7 | 018 (sigue, pantalla a pantalla) | 008 Seguimiento y control | - | 007 |
| 8 | 010 CMI completo | 009 Cierre | - | 008 |
| 9 | 018 (Cierre) y después 012 (Nivel 3) | 019 Alertas | 013 Integración y demo | 009, 011, 016, 018 |
| 10 | 014 Despliegue (Nivel 3) | - | - | 016, 019 |

En las olas 6 y 7 Erick tiene huecos mientras Daniel recorre la cadena de fases. La propuesta P1 de la sección 3.5 los aprovecha.

### 3.4 Resumen de specs

| ID | Rama | Spec | Nivel | Tamaño | Responsable | Depende de |
|---|---|---|---|---|---|---|
| 000 | `feat/000-constitucion-y-spec-kit` | Constitución y preparación de Spec Kit | 1 | S | Ricardo | - |
| 001 | `feat/001-base-aplicacion` | Base de la aplicación | 1 | S | Erick | 000 |
| 002 | `feat/002-usuarios-roles` | Usuarios, roles, aislamiento y auditoría | 1 | M | Erick | 001 |
| 003 | `feat/003-portafolio-fases` | Portafolio de proyectos y motor de fases | 1 | L | Erick | 002 |
| 004 | `feat/004-fase-inicio` | Fase de Inicio | 1 | M | Daniel | 003 |
| 005 | `feat/005-cmi-basico` | CMI básico de proyecto y de portafolio | 1 | M | Erick | 003 |
| 006 | `feat/006-fase-planificacion` | Fase de Planificación y líneas base | 1 | L | Daniel | 004 |
| 007 | `feat/007-fase-ejecucion` | Fase de Ejecución | 1 | L | Daniel | 006 |
| 008 | `feat/008-seguimiento-control` | Seguimiento, control y cambios | 1 | L | Daniel | 007 |
| 009 | `feat/009-fase-cierre` | Fase de Cierre | 1 | M | Daniel | 008 |
| 010 | `feat/010-cmi-completo` | CMI completo y exportación | 2 | L | Erick | 005, 008 |
| 011 | `feat/011-observabilidad` | Observabilidad: métricas, Prometheus y Grafana en local y en CI | 2 | L | Erick | 003, 015, 016 |
| 012 | `feat/012-auditoria-wcag` | Auditoría de UX y accesibilidad WCAG 2.2 AA | 3 | M | Erick | 018 |
| 013 | `feat/013-integracion-y-demo` | Integración final, datos de demostración y documentación de entrega | 2 | M | Ricardo | 009, 011, 016, 018 |
| 014 | `feat/014-despliegue-produccion` | Despliegue al entorno objetivo | 3 | M | Erick | 016, 019 |
| 015 | `feat/015-infraestructura-compose` | Infraestructura local con Docker Compose | 2 | M | Daniel | - (en paralelo desde el inicio) |
| 016 | `feat/016-workflow-ci` | Workflow de CI: análisis estático, tests y SonarQube | 2 | M | Daniel | 001, 015 |
| 017 | `feat/017-base-visual` | Base visual: layout, navegación, tema y componentes | 1 | M | Daniel | 001 |
| 018 | `feat/018-pantallas-demo` | Pantallas del recorrido de la demo | 1 | M | Erick | 017, 009 |
| 019 | `feat/019-alertas` | Alertas con Prometheus y Alertmanager | 2 | S | Daniel | 011, 015 |

**Puntos por nivel:** Nivel 1 = 26, Nivel 2 = 13, Nivel 3 = 4. Total = 43.

### 3.5 Ruta crítica y factibilidad

**Ruta crítica** (la cadena que más condiciona el resto; todo lo demás tiene holgura respecto a ella):

`000 → 001 → 002 → 003 → 004 → 006 → 007 → 008 → 009 → 018 → 013`

Son 24 de los 43 puntos, en secuencia: ninguna se puede empezar antes de fusionar la anterior. Con la escala de la sección 7 (S hasta 1 día-persona, M de 2 a 3, L de 4 a 5) la ruta crítica sola son **28 a 37 días de trabajo seguidos**, y da igual cuántas personas haya, porque es una cadena.

**Esfuerzo total:**

| | Puntos | Días-persona (escala de la sección 7) |
|---|---|---|
| Nivel 1 | 26 | 30 a 40 |
| Nivel 2 | 13 | 15 a 20 |
| Nivel 3 | 4 | 4 a 6 |
| **Total** | **43** | **49 a 66** |
| Capacidad en una semana (Erick y Daniel, 5 a 7 días cada uno, más Ricardo en 000 y 013) | | **12 a 17** |

**Veredicto: no cabe en una semana tal como está.** Ni siquiera el Nivel 1 cabe con la escala del propio plan: pide entre 2 y 3 veces la capacidad, y la ruta crítica pide entre 4 y 5 semanas de calendario. La escala se pensó para trabajo manual. Con Claude Code y Spec Kit el esfuerzo por spec puede bajar mucho, pero eso es un supuesto, no un dato: aunque bajara a un tercio, la ruta crítica seguiría en 9 a 12 días.

**Propuestas para que quepa** (no están aplicadas en las tablas; se aplican si el equipo las aprueba):

| # | Propuesta | Qué ahorra | Coste |
|---|---|---|---|
| P1 | **Romper la cadena de fases.** La spec 003 crea el modelo de datos completo (las clases de `docs/arquitectura.json` como modelos y colecciones) y un seeder con un proyecto en cada fase. Así 004, 006, 007, 008 y 009 dependen solo de 003 y se reparten en paralelo entre Erick y Daniel. | La ruta crítica baja de 24 a unos 14 puntos (`000 → 001 → 002 → 003 → la fase más larga → 018 → 013`) y Erick deja de tener huecos. | 003 crece (sigue siendo L, pero llena). Hay que acordar el modelo antes de empezar las fases. |
| P2 | **Versión demo de cada fase.** Dentro de 004 a 009 entra primero solo lo que sale en el guion (sección 11). RACI, plan de comunicaciones, criterios de calidad, incidentes (CU-21), seguimiento de riesgos y lecciones en curso (CU-27), recuperación de contraseña (CU-02), configurar catálogos (CU-05) y la bitácora consultable (CU-04) pasan al final del Nivel 1, como lo primero que se recorta en él. | 006, 007 y 008 pasan de L a M: 3 puntos y unos 6 días-persona, casi todo en la ruta crítica. | Esos casos de uso solo se ven diseñados, no funcionando, si no da tiempo. |
| P3 | **Ciclo de Spec Kit ligero.** `specify → plan → tasks → implement` en todas las specs. El ciclo completo, con `clarify`, `checklist` y `analyze`, solo en dos specs representativas (por ejemplo 003 y 008) para mostrar el SDD completo al profesor. | Entre un 20 y un 30 % del tiempo de cada spec (estimación). | Menos red de seguridad contra requisitos ambiguos. |

Con P1, P2 y P3 el Nivel 1 cabe **con riesgo alto**, y el Nivel 2 cabe **solo en parte**: 015 y 016 (Docker Compose, SonarQube, Prometheus y Grafana en local y el CI con Quality Gate) sí, porque Daniel los hace en las olas 1 a 3 mientras espera a 003. Lo demás del Nivel 2 es lo primero que cae (sección 3.6). El Nivel 3 no cabe. La palanca más grande sería una tercera persona en las specs de fase; no se aplica porque la carga de Ricardo se mantiene ligera.

### 3.6 Qué se cae primero

Si falta tiempo, se sacrifica en este orden (lo primero de la lista cae primero):

1. **Nivel 3 entero:** 014 (despliegue al entorno objetivo, CU-37), 012 (auditoría WCAG 2.2 AA), el Gantt dentro de 006 y el Excel dentro de 010.
2. **019 Alertas** (CU-38).
3. **010 CMI completo**, de fuera hacia dentro: primero la exportación a PDF (CU-32), luego tendencias y ranking, luego la configuración de indicadores y umbrales (CU-06). El CMI básico de 005 se mantiene.
4. **011, parte de CI:** el entorno efímero con k6 y la captura en el comentario del PR. Se mantienen el exportador de métricas y Prometheus y Grafana en local, que se demuestran en vivo con una carga de k6 local.
5. **013, parte de documentación:** la guía por rol y el README largo. Los seeders y los usuarios de prueba no caen.
6. **Dentro del Nivel 1**, lo que la propuesta P2 deja al final.

**No caen nunca:** el recorrido principal, 015 y 016.

### 3.7 Recorte del 2026-12-07 (manda sobre 3.3, 3.5, 3.6, 7.2 y 7.3)

**Por qué.** Hay que terminar hoy, y la cadena de fases (004 → 006 → 007 → 008 → 009) va en serie: no se puede repartir entre dos personas. Para que quepa se aplican las propuestas P1, P2 y P3 de la sección 3.5 y se quitan las specs que no salen en la demo ni en los criterios de aceptación de `prompt.md` §8. Lo propone Erick. Cambia el reparto de Daniel y de Ricardo: lo confirman al revisar el PR de este cambio.

**Lo hecho no cambia.** Siguen igual `main` (001, 002, 003, 005, 015 y 016), la 011 (PR #34), la 017 y la arquitectura de `docs/`: el recorte no toca `docs/arquitectura.json` ni los diagramas.

**Specs que quedan**

| Spec | Une | Entra | No entra | Quién | Depende de |
|---|---|---|---|---|---|
| **020 · Modelo de datos de las fases** (nueva, S) | P1 | Los modelos, enumerados e índices de las clases de Inicio a Cierre, tal como los reparte ADR-002: embebidos en `proyectos` (acta, interesados, plan con la RACI, informe final) y colecciones propias (`lineas_base`, `tareas`, `registros_horas`, `incidentes`, `entregables`, `solicitudes_cambio`, `riesgos`, `lecciones`, `cortes_evm`). Con sus fábricas para las pruebas. Sin pantallas. | Reglas de negocio y pantallas, que son de cada fase. | Erick | 003 |
| **004 · Inicio y Planificación** (M) | 004 y 006 | Acta de constitución con aprobación del sponsor; interesados con poder e interés; enfoque de desarrollo; EDT o backlog como lista; cronograma con hitos como tabla; presupuesto por partidas; matriz RACI como tabla; riesgos con probabilidad, impacto y severidad; plan de comunicaciones y criterios de calidad como texto; propuesta y aprobación de las líneas base. Marca los entregables obligatorios de las dos fases. | La vista Gantt (ya era Nivel 3). | Daniel | 020 y 017 |
| **007 · Ejecución y Seguimiento** (M) | 007 y 008 | Tareas con responsable, estado y avance en un Kanban con botones; horas y costos reales; incidentes; entregables con la conformidad del cliente; valor ganado (PV, EV, AC, CPI, SPI, EAC) con semáforos frente a la línea base; solicitudes de cambio con aprobación que crean una versión nueva de la línea base y quedan en la bitácora; seguimiento de riesgos como cambio de estado. | Arrastrar tarjetas en el Kanban. | Erick | 020 y 017 |
| **009 · Cierre** (S) | - | Aceptación formal de los entregables; informe final frente a la línea base (alcance, plazo, costo y calidad); lecciones aprendidas; archivo en solo lectura. | - | Daniel | 020; el informe usa el valor ganado de 007 |
| **010 · CMI completo** (M, reducida) | - | Las 4 perspectivas con los indicadores que salen de las specs anteriores (CPI, SPI, EAC frente a BAC, entregables aceptados, incidentes abiertos, riesgos altos abiertos, solicitudes de cambio, lecciones aprendidas, rotación del equipo y los de la 005); metas y umbrales configurables por el Superadmin (CU-06); ranking de salud; presupuesto total frente al ejecutado; exportación a PDF (CU-32). La tendencia sale de los cortes de valor ganado. | El registro manual de la satisfacción del sponsor y la capacitación (así no cambia la arquitectura), la medición diaria y el Excel. | Erick | 007 (y 004 y 009 para sus indicadores) |
| **013 · Datos de demostración y entrega** (M) | 013 | 1 Superadmin, 3 gerentes y 5 proyectos en distintas fases y estados de salud; README; guía breve por rol. | La guía larga. | Ricardo | 004, 007 y 009 |

Las specs 004 y 007 unen dos fichas cada una, pero solo con la versión de la demo (P2), así que siguen siendo pequeñas (constitución, principio VIII). Cada una hace sus pantallas con los componentes de la 017.

**Se quitan**

| Spec | Qué pasa |
|---|---|
| 012 Auditoría WCAG 2.2 AA | La base visual de la 017 ya cubre teclado, foco y contraste. Si sobra tiempo al final, una pasada automática corta. |
| 014 Despliegue al entorno objetivo | Era Nivel 3 (sección 3.6). |
| 018 Pantallas de la demo | Cada spec de fase hace sus pantallas. |
| 019 Alertas | Era lo siguiente en caer (sección 3.6). |

**Ciclo de Spec Kit ligero (P3).** `specify → plan → tasks → implement`, sin `clarify` ni `analyze`. No cambia lo que exige la constitución: pruebas antes que el código, cobertura de al menos un 80 % y el Quality Gate de SonarQube en verde. Si se recortan pruebas, el PR no se puede fusionar.

**Orden y reparto para hoy**

| Paso | Erick | Daniel | Ricardo |
|---|---|---|---|
| 1 | 020 Modelo de datos (~1 h) y fusionar la 011 (#34) | Terminar y fusionar la 017 (~1 h) | Revisar los PR |
| 2 | 007 Ejecución y Seguimiento (~3 h) | 004 Inicio y Planificación (~2,5 h) | Revisar los PR |
| 3 | 010 CMI completo reducida (~2 h) | 009 Cierre (~1 h) | 013 Datos de demostración y entrega (~1,5 h) |

Ramas: `feat/020-modelo-de-datos`, `feat/004-inicio-y-planificacion`, `feat/007-ejecucion-y-seguimiento`, `feat/009-fase-cierre`, `feat/010-cmi-completo` y `feat/013-integracion-y-demo` (ya existe).

**Si algo se retrasa, cae en este orden:** el PDF de la 010, el ranking de salud, la configuración de umbrales (queda el CMI de la 005) y la guía por rol de la 013.

**Lo que se pierde frente a `prompt.md`:** la revisión WCAG 2.2 AA (§8), el despliegue a producción con alertas (§7), la vista Gantt, la exportación a Excel y arrastrar tarjetas en el Kanban. Se dice en la defensa como alcance pendiente.

**Coordinación**
- **013 (PR #26):** las tareas que esperaban a la 018 pasan a esperar a 004, 007 y 009.
- **Issues:**
  - #16 (012), #18 (014), #22 (018) y #23 (019) se cierran como fuera de alcance.
  - #8 y #10 pasan a la nueva 004, y #11 y #12 a la nueva 007.
  - Se abre uno para la 020.

  Se hace al fusionar este cambio.
- **010:** la spec de la rama `feat/010-cmi-completo` (dos PR y registro manual) se rehace con este alcance.

---

## 4. Detalle de cada spec

Cada bloque incluye un prompt listo para `/speckit-specify`. Como pide Spec Kit, **los prompts describen el qué y el por qué, no la tecnología**; el stack se indica en `/speckit-plan` (sección 5).

### 001 · Base de la aplicación

- **Objetivo:** tener desde el principio un esqueleto ejecutable sobre el que trabajan todas las demás specs.
- **Incluye:** proyecto Laravel con una página de estado, contenedores de la aplicación y de MongoDB levantados con un solo comando, y las herramientas de calidad configuradas para ejecutarse en local (formato, análisis estático y tests).
- **No incluye:** el workflow de CI (spec 016) ni SonarQube, Prometheus y Grafana (specs 015 y 011).
- **Criterios clave:** la aplicación y la base de datos se levantan con un comando; la página de estado confirma la conexión a la base de datos; las herramientas de calidad pasan en local.

```text
/speckit-specify Como equipo de desarrollo necesitamos una base del sistema que se levante en local con un solo comando, junto con su base de datos, y que muestre una página de estado que confirme que la aplicación funciona y está conectada a la base de datos. Las herramientas de formato, análisis estático y pruebas deben poder ejecutarse en local desde el primer día para que todas las especificaciones siguientes las usen.
```

### 002 · Usuarios, roles, aislamiento y auditoría

- **Objetivo:** implementar los dos roles y la regla de que cada gerente solo accede a sus proyectos.
- **Incluye:** inicio de sesión y recuperación de contraseña; gestión de usuarios por el Superadmin (crear, desactivar, asignar rol); bitácora de auditoría consultable por el Superadmin.
- **Criterios clave:** un gerente que intenta acceder a un proyecto ajeno recibe acceso denegado (test); cada alta, baja o cambio de rol queda en la auditoría.

```text
/speckit-specify Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin.
```

### 003 · Portafolio de proyectos y motor de fases

- **Objetivo:** dar de alta los proyectos y crear el mecanismo genérico de fases con aprobación de paso, que reutilizarán las specs 004 a 009.
- **Incluye:** alta y edición de proyectos por el Superadmin, asignación de gerente, listado del portafolio con filtros, las 5 fases en orden, una lista configurable de entregables obligatorios por fase, la solicitud y el registro de la aprobación de paso de fase, y un indicador de progreso del ciclo de vida.
- **Criterios clave:** no se puede avanzar de fase con entregables obligatorios pendientes; la aprobación guarda la fecha, el responsable y un comentario; no se puede saltar ni retroceder de fase sin un registro.

```text
/speckit-specify El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar.
```

### 004 · Fase de Inicio

- **Objetivo:** cubrir los entregables de Inicio (dominios de desempeño **Interesados** y **Enfoque de desarrollo y ciclo de vida**).
- **Incluye:** acta de constitución, registro de interesados con su matriz de poder e interés, y la aprobación del sponsor.
- **Criterios clave:** con el acta aprobada y al menos un interesado registrado, la fase cumple sus entregables obligatorios; los cambios en el acta se auditan.

```text
/speckit-specify En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación.
```

### 005 · CMI básico

- **Objetivo:** mostrar dentro del recorrido principal un cuadro de mando por proyecto y uno del portafolio con los datos disponibles.
- **Incluye:** CMI de proyecto (fase actual, días en la fase, entregables completos o pendientes, salud general) y CMI de portafolio (proyectos por fase y por gerente, proyectos con alertas, acceso al detalle de cada proyecto).
- **Criterios clave:** cada rol ve solo su CMI; los datos coinciden con los registros; el semáforo usa umbrales por defecto.

```text
/speckit-specify Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol.
```

### 006 · Fase de Planificación y líneas base

- **Objetivo:** cubrir la Planificación (dominios **Planificación**, **Equipo** e **Incertidumbre**) y fijar las líneas base de alcance, cronograma y costo.
- **Incluye:** elección del enfoque (predictivo, ágil o híbrido); EDT/WBS o backlog según el enfoque; cronograma con hitos (como tabla; la vista Gantt es de Nivel 3); presupuesto por partidas; matriz RACI; registro de riesgos; plan de comunicaciones; criterios de calidad y de aceptación; aprobación y congelación de las líneas base.
- **Criterios clave:** después de aprobadas, las líneas base no se pueden editar directamente (solo mediante cambios, en la spec 008); el registro de riesgos calcula la severidad (probabilidad × impacto).

```text
/speckit-specify En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas. La vista del cronograma como diagrama de Gantt se añade al final, si da tiempo.
```

### 007 · Fase de Ejecución

- **Objetivo:** registrar el trabajo real (dominios **Trabajo del proyecto**, **Entrega** y **Equipo**).
- **Incluye:** tareas vinculadas al cronograma o al backlog en vista Kanban, registro de horas y costos reales, registro de incidentes y entrega de entregables con aceptación del cliente.
- **Criterios clave:** el avance real y el costo real (AC) quedan disponibles para el cálculo de valor ganado; un entregable rechazado vuelve a trabajo con un motivo.

```text
/speckit-specify En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base.
```

### 008 · Seguimiento, control y cambios

- **Objetivo:** medir el desempeño frente a las líneas base (dominios **Medición** e **Incertidumbre**) y gobernar los cambios.
- **Incluye:** valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) con fecha de corte; semáforos con umbrales; solicitudes de cambio con análisis de impacto y aprobación, que generan una nueva versión de la línea base; seguimiento de riesgos (estado, disparadores, riesgos materializados); lecciones aprendidas en curso.
- **Criterios clave:** el cálculo de EVM se valida con tests sobre casos numéricos conocidos; una solicitud de cambio aprobada crea una nueva versión de la línea base y conserva el historial.

```text
/speckit-specify Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen.
```

### 009 · Fase de Cierre

- **Objetivo:** cerrar formalmente el proyecto (dominios **Entrega** y **Medición**).
- **Incluye:** comprobación de que todos los entregables están aceptados, informe final comparado con las líneas base, lecciones aprendidas consolidadas, aprobación del cierre y archivo del proyecto en solo lectura.
- **Criterios clave:** no se puede cerrar con entregables sin aceptar ni con cambios pendientes; un proyecto cerrado no admite ediciones pero sigue consultable y cuenta en el CMI del portafolio.

```text
/speckit-specify Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio.
```

### 010 · CMI completo (Balanced Scorecard)

- **Objetivo:** completar los cuadros de mando de `prompt.md` §4.
- **Incluye:** las 4 perspectivas (financiera, cliente e interesados, procesos internos, aprendizaje y crecimiento) con KPIs, metas y umbrales configurables por el Superadmin; tendencias en el tiempo; ranking de salud del portafolio; presupuesto total frente al ejecutado; exportación a PDF. La exportación a Excel es de Nivel 3.
- **Criterios clave:** los KPIs coinciden con los cálculos de la spec 008; un cambio de umbral se refleja en los semáforos; los archivos exportados contienen los mismos datos que se ven en pantalla.

```text
/speckit-specify Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y, al final si da tiempo, a Excel.
```

### 011 · Observabilidad: métricas, Prometheus y Grafana en local y en CI

- **Objetivo:** cumplir `prompt.md` §7.4 y §7.5: métricas de la aplicación visibles en Grafana en local y en cada PR.
- **Incluye, en este orden:** primero, exposición de métricas de la aplicación y panel de Grafana versionado alimentado por Prometheus en local; después, en CI, entorno efímero por PR, prueba de carga corta, captura del panel y ampliación del comentario del PR con las métricas.
- **No incluye:** alertas (spec 019) ni producción (spec 014).
- **Criterios clave:** el panel muestra latencia p95, tasa de errores, peticiones por segundo y memoria; el comentario del PR incluye esas cuatro métricas y la captura del panel.

```text
/speckit-specify Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en local y en cada Pull Request. La aplicación expone métricas de latencia, errores, peticiones y memoria, y un panel de monitoreo versionado en el repositorio las muestra. En cada PR se levanta un entorno temporal, se ejecuta una prueba de carga corta y se recogen la latencia p95, la tasa de errores, las peticiones por segundo y el consumo de memoria. El comentario automático del PR se amplía con esas métricas y con una captura del panel de monitoreo.
```

### 012 · Auditoría de UX y accesibilidad WCAG 2.2 AA (Nivel 3)

- **Objetivo:** cerrar los criterios transversales de usabilidad y accesibilidad de `prompt.md` §5 más allá de lo que ya da la base visual.
- **Incluye:** auditoría con las heurísticas de Nielsen y WCAG 2.2 AA y la corrección de lo encontrado en todas las vistas, también las que no salen en la demo.
- **No incluye:** el pulido de las pantallas de la demo (spec 018).
- **Criterios clave:** sin errores críticos en la revisión automática de accesibilidad; navegación completa por teclado con foco visible.

```text
/speckit-specify Antes de la entrega final necesitamos garantizar que toda la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos) en todas las vistas.
```

### 013 · Integración final, datos de demostración y documentación de entrega

- **Objetivo:** dejar la entrega lista para la defensa (`prompt.md` §8 y §9), comprobando que todas las specs funcionan juntas.
- **Incluye:** datos semilla de demostración (1 Superadmin, 3 gerentes, aprobadores y miembros, y 5 proyectos, al menos uno en cada fase, con distintos estados de salud), usuarios de prueba documentados, un comando para reiniciar los datos de la demo, prueba de integración del recorrido completo, ensayo del guion de demo y del plan B (sección 11), README final, guía de uso por rol y enlace a la arquitectura de `docs/`.
- **Criterios clave:** la demo se levanta con un comando y muestra todos los estados; el guion de la sección 11 se recorre sin errores; el README remite a `docs/`.

```text
/speckit-specify Antes de la entrega final necesitamos datos de demostración realistas con un Superadmin, tres gerentes, aprobadores, miembros y cinco proyectos en distintas fases y estados de salud, usuarios de prueba documentados, una forma de reiniciar los datos de la demo, una prueba que recorra el ciclo de vida completo de un proyecto de principio a fin, una guía breve de uso para cada rol y la documentación de instalación que remita a la arquitectura ya documentada.
```

### 014 · Despliegue al entorno objetivo (Nivel 3)

- **Objetivo:** desplegar automáticamente a producción desde la rama principal (`DE-06`, `DE-14`, proceso «Despliegue a producción» del JSON).
- **Incluye:** runner autohospedado en el host de producción, workflow que construye la imagen y ejecuta `docker compose pull` y `up` solo al integrar en `main`, y actualización de paneles y reglas de alerta.
- **Criterios clave:** un merge a `main` deja la versión nueva en marcha en el host; un push a otra rama no despliega.

```text
/speckit-specify Como equipo necesitamos que cada integración en la rama principal se despliegue sola en el servidor de producción: se construye la imagen de la aplicación, el servidor descarga las imágenes nuevas, reinicia los servicios y actualiza los paneles y las reglas de alerta. Ninguna otra rama debe desplegar.
```

### 015 · Infraestructura local con Docker Compose

- **Objetivo:** levantar con un solo comando todos los servicios de la arquitectura en local, en paralelo con la aplicación desde el inicio.
- **Incluye:** SonarQube, Prometheus y Grafana como servicios del mismo Compose que la aplicación y MongoDB; configuración de Prometheus versionada; Grafana con su fuente de datos y su carpeta de paneles aprovisionadas desde el repositorio; Mailpit, que simula los sistemas externos de correo y de receptor de alertas (decisión D3, sección 12.2).
- **No incluye:** el panel con las métricas de la aplicación (spec 011) ni las reglas de alerta (spec 019).
- **Criterios clave:** un solo comando levanta todo; Grafana arranca con Prometheus como fuente de datos sin pasos manuales; SonarQube responde en su puerto.

```text
/speckit-specify Como equipo necesitamos que toda la infraestructura de calidad y observabilidad (el servidor de análisis de calidad, el recolector de métricas, el panel de monitoreo y un simulador de los servicios externos de correo y alertas) se levante en local con el mismo comando que la aplicación, ya configurada desde el repositorio y sin pasos manuales, para usarla en el desarrollo y en la demo sin depender de internet.
```

### 016 · Workflow de CI: análisis estático, tests y SonarQube

- **Objetivo:** que cada PR hacia `main` y cada push a `main` pasen la cadena de calidad del JSON y que el resultado bloquee la integración si falla (`P§7`, `R-001`, ADR-008).
- **Incluye:** un workflow en `.github/workflows/` que se dispara en `pull_request` hacia `main` y en `push` a `main`; análisis estático; tests con cobertura contra una base de datos efímera; análisis en un SonarQube Community efímero que espera el Quality Gate; informe como artefacto del job (`DE-12`); comentario automático en el PR con tests, cobertura y estado del Quality Gate. La sección 9 detalla cada paso frente al JSON.
- **No incluye:** el entorno efímero con métricas y carga (spec 011) ni el despliegue (spec 014).
- **Criterios clave:** el workflow corre en un PR de prueba; falla cuando falla un test, el análisis estático o el Quality Gate; el resultado se ve con `gh run list`.

```text
/speckit-specify Como equipo necesitamos que cada Pull Request hacia la rama principal, y cada integración en ella, ejecuten de forma automática el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. En los Pull Request, al terminar, se publica un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate, con el informe completo adjunto a la ejecución.
```

### 017 · Base visual: layout, navegación, tema y componentes

- **Objetivo:** que todas las pantallas se vean cuidadas y coherentes sin que cada spec invente su estilo.
- **Incluye:** layout común (cabecera, navegación por rol, migas, zona de mensajes), tema (colores, tipografía y espaciado definidos en un solo sitio), componentes reutilizables (botón, campo con error, tabla, tarjeta, insignia de estado y semáforo, mensaje de éxito o error, estado vacío, diálogo de confirmación), pantalla de inicio de sesión y páginas de error 403, 404 y 500.
- **No incluye:** las pantallas de cada fase (las hacen 002 a 009 con estos componentes) ni el pulido final de la demo (spec 018).
- **Criterios clave:** una página de muestra, solo en local, enseña todos los componentes; el inicio de sesión y las páginas de error usan el layout; la interfaz funciona sin internet.

```text
/speckit-specify Como equipo necesitamos una base visual común para toda la aplicación: una estructura de página con cabecera y navegación según el rol, un tema de colores y tipografía único, y componentes reutilizables (botones, campos de formulario con sus errores, tablas, tarjetas, indicadores de estado tipo semáforo, mensajes de éxito y error, estados vacíos y diálogos de confirmación), además de la pantalla de inicio de sesión y las páginas de error. Todo en español y funcionando sin conexión a internet.
```

### 018 · Pantallas del recorrido de la demo

- **Objetivo:** que las pantallas que se enseñan en la demo (sección 11) se vean cuidadas y no fallen en vivo.
- **Incluye:** aplicar la base visual a las pantallas del recorrido (portafolio y panel, detalle del proyecto con su fase y lo que falta para avanzar, Inicio, Planificación, Kanban de Ejecución, valor ganado y cambios, Cierre y CMI de proyecto), estados vacíos y de error en ese recorrido, mensajes de confirmación y navegación guiada por fases. Se hace pantalla a pantalla, a medida que se fusiona cada spec de fase.
- **No incluye:** pantallas que no salen en la demo ni la auditoría WCAG completa (spec 012).
- **Criterios clave:** cada pantalla del guion usa el layout y los componentes de 017; cada lista del recorrido tiene estado vacío; los errores de validación se muestran por campo en español.

```text
/speckit-specify Las pantallas que recorre la demostración (portafolio, detalle del proyecto con su fase, Inicio, Planificación, tablero de Ejecución, valor ganado y cambios, Cierre y cuadro de mando del proyecto) deben verse cuidadas y coherentes, guiar al usuario por las fases, mostrar estados vacíos con la siguiente acción posible y mensajes de error claros en español cuando algo falla.
```

### 019 · Alertas con Prometheus y Alertmanager

- **Objetivo:** emitir alertas de monitoreo cuando la aplicación se degrada (CU-38, `DE-13`).
- **Incluye:** reglas de alerta versionadas en Prometheus (tasa de errores y latencia p95 sobre un umbral), Alertmanager en el Compose con un perfil propio (`S-13`) y entrega de la alerta al receptor simulado de 015.
- **Criterios clave:** forzar errores en local dispara la alerta y llega al receptor; las reglas se validan en CI.

```text
/speckit-specify Como equipo necesitamos que el sistema de monitoreo genere una alerta cuando la tasa de errores o la latencia de la aplicación superan un umbral definido, y que esa alerta llegue a un destinatario, para enterarnos de los problemas sin estar mirando el panel.
```

---

## 5. Prompt base para `/speckit-plan`

Se reutiliza en cada spec añadiendo al final las decisiones técnicas propias de esa spec. Las versiones están verificadas en las fuentes oficiales (sección 12.1):

```text
/speckit-plan Stack: Laravel 13 (última versión estable) sobre PHP 8.4 con PHP-FPM, con arquitectura MVC: Controllers delgados, Policies para la autorización por proyecto, Form Requests para la validación y Services para la lógica de negocio. Vistas Blade con Tailwind CSS compilado con Vite, los componentes de la base visual (spec 017), Chart.js para los cuadros de mando y SortableJS para el Kanban. Base de datos MongoDB 8.0 con el paquete oficial mongodb/laravel-mongodb 5.x (5.12 o superior) y la extensión mongodb 2.x de PHP: documenta en data-model.md qué se embebe y qué se referencia, y los índices. Tests con Pest (cobertura con PCOV) escritos antes de la implementación, con cobertura ≥ 80 % en Services y Policies. Entorno local con Docker Compose. CI en GitHub Actions con Pint, Larastan, Pest con cobertura, SonarQube Community efímero con Quality Gate bloqueante y comentario automático en el PR. Interfaz en español. Todo gratuito y sin depender de internet en la demo.
```

## 6. Apoyo de las skills instaladas

| Momento | Skill | Uso |
|---|---|---|
| `/speckit-specify` y `/speckit-clarify` (004 a 010) | `pmbok-project-management` | Validar entregables, terminología y dominios de la 7.ª edición. |
| `/speckit-plan` (001, 003, 008, 011) | `senior-architect` | Decisiones de arquitectura, modelo de datos en MongoDB y ADRs. |
| `/speckit-implement` (vistas de todas las specs, en especial 017, 018 y 012) | `modern-web-guidance` | Formularios, diálogos, tablas, accesibilidad y rendimiento web. |

---

## 7. Fichas de las specs y reparto del trabajo

Las fichas concretan cada spec de la sección 4 contra la arquitectura de `docs/`:
- los casos de uso (CU-xx) salen de `docs/arquitectura.json`;
- los componentes se nombran con su id del JSON;
- los requisitos (`P§n`, `R-NNN`, `DE-xx`) se citan como en `docs/decisiones-arquitectonicas.md`.

No hay un `requisitos.md`: los requisitos están en `prompt.md` y en la sección 4 de este plan. Cada spec se refina después con `/speckit-specify` y `/speckit-clarify`, como indica la sección 1.

**Estimación** (esfuerzo, no fechas):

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

> Las fichas de 004, 006, 007, 008, 009, 010, 012, 013, 014, 018 y 019 quedan modificadas por el recorte del 2026-12-07 (sección 3.7).

#### 000 · Constitución y preparación de Spec Kit (S · Ricardo)
- **Nivel:** 1.
- **Objetivo:** dejar Spec Kit listo para que Erick y Daniel arranquen sus specs desde el principio.
- **Alcance:**
  - **Entra:** `specify init`, la constitución de la sección 2.1 y la comprobación de `/speckit-*` con la versión instalada.
  - **No entra:** ninguna funcionalidad.
- **Cubre:** `R§1`, `R§2`, `C-1` a `C-8`.
- **Componentes:** ninguno.
- **Aceptación:**
  - existe `.specify/memory/constitution.md` con los 8 principios;
  - `specify check` pasa;
  - un `/speckit-specify` de prueba crea la carpeta de la spec.
- **Dependencias:** ninguna.

#### 001 · Base de la aplicación (S · Erick)
- **Nivel:** 1.
- **Objetivo:** esqueleto ejecutable sobre el que trabajan todas las specs.
- **Alcance:**
  - **Entra:** proyecto Laravel 13 con página de estado; imagen de la app con PHP 8.4 (PHP-FPM) y las extensiones mongodb 2.x, apcu y pcov; `docker-compose.yml` con los servicios `app` y `mongodb` (MongoDB 8.0); Pint, Larastan y Pest configurados y ejecutables dentro del contenedor.
  - **No entra:** el workflow de CI (016) ni SonarQube, Prometheus y Grafana (015 y 011).
- **Cubre:** `RS-01`, `RS-03`, `RS-05` (app y base de datos), `P§6`, `P-07` (versiones).
- **Componentes:** `controladores`, `vistas-blade`, `modelos`, `mongodb`; nodos `app-local` y `mongo-local`.
- **Aceptación:**
  - `docker compose up -d` levanta `app` y `mongodb` y la página de estado responde 200 e indica que la conexión a MongoDB funciona;
  - `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` y `vendor/bin/pest` pasan dentro del contenedor;
  - `composer.json` fija `php` ^8.4, Laravel 13 y `mongodb/laravel-mongodb` ^5.12.
- **Dependencias:** 000.

#### 002 · Usuarios, roles, aislamiento y auditoría (M · Erick)
- **Nivel:** 1.
- **Objetivo:** acceso con roles globales y por proyecto, aislamiento entre proyectos y bitácora.
- **Alcance:**
  - **Entra:** inicio de sesión, recuperación de contraseña (el correo llega al simulador de 015), gestión de usuarios por el Superadmin, Policies por proyecto y bitácora consultable.
  - **No entra:** membresías de un proyecto concreto (spec 003).
- **Cubre:** CU-01, CU-02, CU-03, CU-04; `R-002`, `DE-01` a `DE-03`, `P-06`.
- **Componentes:** `autenticacion`, `policies`, `form-requests`, `controladores`, `svc-auditoria`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - un gerente que abre un proyecto ajeno recibe 403 (test);
  - alta, baja y cambio de rol quedan en la bitácora con el valor anterior y el nuevo;
  - el enlace de recuperación de contraseña caduca.
- **Dependencias:** 001.

#### 003 · Portafolio de proyectos y motor de fases (L · Erick)
- **Nivel:** 1.
- **Objetivo:** alta de proyectos y mecanismo genérico de fases con aprobación.
- **Alcance:**
  - **Entra:** alta y edición de proyectos, asignación de gerente, membresías (Aprobador y Miembro), portafolio con filtros, entregables obligatorios configurables, y propuesta y aprobación de avance de fase.
  - **No entra:** los entregables concretos de cada fase (specs 004 a 009).
- **Cubre:** CU-05, CU-07, CU-08, CU-09, CU-39, CU-10, CU-11, CU-12; `R-003`, `DE-01`; proceso «Avance de fase»; escenario ESC-03.
- **Componentes:** `svc-fases`, `svc-auditoria`, `policies`, `controladores`, `form-requests`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - no se avanza de fase con entregables obligatorios pendientes;
  - la aprobación guarda fecha, Aprobador y comentario;
  - no se salta ni se retrocede de fase sin un registro;
  - el portafolio filtra por fase, gerente y estado.
- **Dependencias:** 002.

#### 004 · Fase de Inicio (M · Daniel)
- **Nivel:** 1.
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
- **Nivel:** 1.
- **Objetivo:** cuadros de mando dentro del recorrido principal.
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
- **Nivel:** 1 (la vista Gantt, Nivel 3).
- **Objetivo:** planificación (dominios Planificación, Equipo e Incertidumbre) y congelación de líneas base.
- **Alcance:**
  - **Entra:** enfoque de desarrollo, EDT o backlog, cronograma con hitos como tabla, presupuesto por partidas, RACI, riesgos con severidad, plan de comunicaciones, criterios de calidad, y propuesta y aprobación de líneas base.
  - **No entra:** la vista Gantt (Nivel 3, `DE-11`) ni los cambios sobre líneas base (008).
- **Cubre:** CU-16, CU-17, CU-41, CU-18; `R-006`.
- **Componentes:** `svc-lineas-base`, `svc-auditoria`, `controladores`, `form-requests`, `modelos`, `vistas-blade`; `diagrama-gantt` en el Nivel 3.
- **Aceptación:**
  - tras aprobarse, las líneas base no se editan directamente;
  - la severidad de un riesgo es probabilidad × impacto (test);
  - la aprobación de líneas base queda auditada.
- **Dependencias:** 004.

#### 007 · Fase de Ejecución (L · Daniel)
- **Nivel:** 1.
- **Objetivo:** registrar el trabajo real (dominios Trabajo del proyecto, Entrega y Equipo).
- **Alcance:**
  - **Entra:** tareas en tablero Kanban, actualización de las tareas propias por el Miembro, horas y costos reales, incidentes, y entrega de entregables con conformidad del cliente.
  - **No entra:** el cálculo de valor ganado (008).
- **Cubre:** CU-19, CU-40, CU-20, CU-21, CU-22, CU-23; `R-007`, `DE-02`, `DE-03`; proceso «Conformidad de entregables».
- **Componentes:** `tablero-kanban`, `controladores`, `form-requests`, `policies`, `svc-auditoria`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - un Miembro solo modifica sus tareas;
  - el costo real (AC) queda disponible por fecha;
  - un entregable rechazado vuelve a «En trabajo» con su motivo.
- **Dependencias:** 006.

#### 008 · Seguimiento, control y cambios (L · Daniel)
- **Nivel:** 1.
- **Objetivo:** medir el desempeño (dominios Medición e Incertidumbre) y gobernar los cambios.
- **Alcance:**
  - **Entra:** valor ganado con fecha de corte y semáforos, solicitudes de cambio con impacto y aprobación que versionan la línea base, seguimiento de riesgos y lecciones aprendidas.
  - **No entra:** el cierre (009).
- **Cubre:** CU-24, CU-25, CU-26, CU-27; `R-008`, `DE-01`; proceso «Control de cambios»; escenarios ESC-05 y ESC-06.
- **Componentes:** `svc-evm`, `svc-lineas-base`, `svc-indicadores`, `svc-auditoria`, `controladores`, `modelos`, `vistas-blade`.
- **Aceptación:**
  - PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC cuadran con casos numéricos conocidos (tests);
  - un cambio aprobado crea una nueva versión de la línea base y conserva el historial;
  - un cambio rechazado guarda el motivo.
- **Dependencias:** 007.

#### 009 · Fase de Cierre (M · Daniel)
- **Nivel:** 1.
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
- **Nivel:** 2 (la exportación a Excel, Nivel 3).
- **Objetivo:** Balanced Scorecard completo de `prompt.md` §4.
- **Alcance:**
  - **Entra:** las 4 perspectivas con KPIs, metas y umbrales configurables, tendencias, ranking de salud, presupuesto total frente al ejecutado, y exportación a PDF.
  - **No entra:** la exportación a Excel (Nivel 3, `DE-11`).
- **Cubre:** CU-06, CU-30, CU-31, CU-32; `R-010`.
- **Componentes:** `svc-indicadores`, `svc-exportacion`, `generador-pdf`, `graficas-cmi`, `controladores`, `modelos`, `vistas-blade`; `generador-excel` en el Nivel 3.
- **Aceptación:**
  - los KPIs coinciden con los cálculos de 008;
  - un cambio de umbral se refleja en los semáforos;
  - el PDF contiene los mismos datos que la pantalla.
- **Dependencias:** 005, 008.

#### 011 · Observabilidad: métricas, Prometheus y Grafana en local y en CI (L · Erick)
- **Nivel:** 2.
- **Objetivo:** métricas de Prometheus y panel de Grafana en local y en cada PR (`prompt.md` §7.4 y §7.5).
- **Alcance:**
  - **Entra, en este orden:** (1) exportador de métricas en la app con el adaptador APCu (`S-12`), objetivo de Prometheus y panel de Grafana versionado con p95, tasa de errores, peticiones por segundo y memoria, funcionando en local; (2) en el workflow de 016, entorno efímero (app, mongodb, prometheus y grafana efímeros), prueba de carga con k6, captura del panel con el renderizador de imágenes de Grafana (`P-21`, decisión D3 de la sección 12.2) como artefacto y comentario del PR ampliado con las 4 métricas.
  - **No entra:** alertas (019) ni producción (014).
- **Cubre:** CU-35, CU-36; `R-011`, `DE-05`; proceso «Pipeline de Pull Request» (pasos de carga, métricas, panel y comentario); escenario ESC-08.
- **Componentes:** `exportador-metricas`, `prometheus-c`, `grafana-c`, `prueba-carga`, `gha`; nodos `prom-local`, `graf-local`, `app-ci`, `prom-ci`, `graf-ci`, `k6-ci`.
- **Aceptación:**
  - con `docker compose up -d` y una carga de k6 en local, el panel de Grafana muestra las 4 métricas;
  - en un PR de prueba el comentario incluye las 4 métricas y el enlace a la captura del panel;
  - si la prueba de carga no se puede ejecutar, el job falla y se ve en `gh run list`.
- **Dependencias:** 003, 015, 016.

#### 012 · Auditoría de UX y accesibilidad WCAG 2.2 AA (M · Erick)
- **Nivel:** 3.
- **Objetivo:** usabilidad y accesibilidad de `prompt.md` §5 en todas las vistas.
- **Alcance:**
  - **Entra:** heurísticas de Nielsen, WCAG 2.2 AA y las correcciones en todas las vistas, también las que no salen en la demo.
  - **No entra:** el pulido de la demo (018) ni la documentación (013).
- **Cubre:** `P§5`, `R-012`.
- **Componentes:** `vistas-blade`, `graficas-cmi`, `tablero-kanban`.
- **Aceptación:**
  - 0 errores críticos en la revisión automática de accesibilidad;
  - todo se recorre con el teclado y con el foco visible.
- **Dependencias:** 018.

#### 013 · Integración final, datos de demostración y documentación de entrega (M · Ricardo)
- **Nivel:** 2.
- **Objetivo:** comprobar que todo funciona junto y dejar la entrega y la demo listas.
- **Alcance:**
  - **Entra:** seeders de demostración (1 Superadmin, 3 gerentes, aprobadores, miembros y 5 proyectos con al menos uno en cada fase y distintos estados de salud), usuarios de prueba documentados en el README, comando de reinicio de los datos de la demo, test de recorrido completo (de Inicio a Cierre), ensayo del guion y del plan B de la sección 11, README final, guía de uso por rol y enlace a `docs/`.
  - **No entra:** cambios de arquitectura.
- **Cubre:** `P§8`, `P§9`, `R-012`.
- **Componentes:** todos, solo para integrarlos (sin componentes nuevos).
- **Aceptación:**
  - la demo se levanta con un comando, sin internet, y muestra proyectos en las 5 fases y con distintos estados de salud;
  - el guion de la sección 11 se recorre de principio a fin sin errores;
  - el test de recorrido completo pasa en CI.
- **Dependencias:** 009, 011, 016, 018.

#### 014 · Despliegue al entorno objetivo (M · Erick)
- **Nivel:** 3.
- **Objetivo:** despliegue automático a producción desde `main`.
- **Alcance:**
  - **Entra:** runner autohospedado en el host objetivo, imagen de la app publicada en el registro de contenedores de GitHub (`P-25`, decisión D3 de la sección 12.2), workflow de despliegue (proceso «Despliegue a producción») que solo corre desde `main`, y actualización de paneles y reglas de alerta.
  - **No entra:** alta disponibilidad ni nube (`DE-06`); las alertas en sí (019).
- **Cubre:** CU-37; `DE-06`, `DE-14`.
- **Componentes:** `gha`, `prometheus-c`, `grafana-c`, `alertmanager-c`; nodos `host-prod`, `docker-prod`, `runner-auto`.
- **Aceptación:**
  - un merge a `main` despliega la versión nueva;
  - otra rama no despliega;
  - el runner no acepta trabajos de PR de forks.
- **Dependencias:** 016, 019.

#### 015 · Infraestructura local con Docker Compose (M · Daniel)
- **Nivel:** 2 (se hace en paralelo desde el inicio).
- **Objetivo:** levantar con un solo comando toda la infraestructura de la arquitectura en local.
- **Alcance:**
  - **Entra:** servicios `sonarqube` (:9000), `prometheus` y `grafana` (:3000) en el mismo `docker-compose.yml` que `app` y `mongodb`; `prometheus.yml` versionado; aprovisionamiento de Grafana (fuente de datos Prometheus y carpeta de paneles) desde el repositorio; Mailpit como simulador de correo y de receptor de alertas (decisión D3 de la sección 12.2); volúmenes para que SonarQube y Grafana conserven su estado entre arranques; imágenes con versión fija, sin `latest`.
  - **No entra:** el panel con las métricas de la app (011) ni las reglas de alerta y Alertmanager (019).
- **Cubre:** `RS-05`, `P§6`, `DE-05`, `S-02`; soporte de CU-34, CU-35 y CU-38.
- **Componentes:** `sonarqube-c`, `prometheus-c`, `grafana-c`; nodos `docker-local`, `sonar-local`, `prom-local`, `graf-local`.
- **Aceptación:**
  - `docker compose up -d` levanta todos los servicios y `docker compose ps` los muestra en marcha;
  - Grafana en `:3000` arranca con Prometheus como fuente de datos sin pasos manuales;
  - SonarQube responde en `:9000` y Prometheus muestra su objetivo `app` (en rojo hasta que exista el exportador de 011);
  - tras un primer `docker compose pull`, todo arranca sin internet.
- **Dependencias:** ninguna (en paralelo desde el inicio; se une con `app` y `mongodb` de 001 en el mismo Compose).

#### 016 · Workflow de CI: análisis estático, tests y SonarQube (M · Daniel)
- **Nivel:** 2.
- **Objetivo:** la cadena de calidad del JSON en cada PR hacia `main` y en cada push a `main`, con el Quality Gate bloqueante.
- **Alcance:**
  - **Entra:** `.github/workflows/ci.yml` con disparadores `pull_request` (rama `main`) y `push` (rama `main`); en el runner alojado de GitHub: Pint y Larastan; Pest con cobertura (PCOV) contra `mongodb` efímera (contenedor de servicio `mongo:8.0`); SonarQube Community efímero en el runner con espera del Quality Gate; informe como artefacto del job (`DE-12`); comentario en el PR (solo en `pull_request`) con tests, cobertura, estado del Quality Gate y enlace al artefacto. Pasos según la sección 9.
  - **No entra:** el entorno efímero con métricas y carga (011) ni el despliegue (014). La protección de rama la activa Ricardo cuando el workflow esté en `main` (sección 9.3).
- **Cubre:** CU-33, CU-34, CU-36; `R-001`, `P§7`, `DE-05`, `DE-12`; ADR-008; proceso «Pipeline de Pull Request» (pasos de análisis, tests, Quality Gate y comentario); escenario ESC-08.
- **Componentes:** `gha`, `analisis-estatico`, `pruebas`, `sonarqube-c`; nodos `runner`, `mongo-ci`, `sonar-ci`.
- **Aceptación:**
  - en un PR de prueba hacia `main` el workflow corre y aparece en `gh run list --workflow ci.yml`;
  - un test que falla deja el run en `failure`; un error de Pint o de Larastan también;
  - un Quality Gate en rojo deja el check en rojo;
  - el PR recibe el comentario con tests, cobertura, estado del Quality Gate y enlace al informe;
  - un push a `main` ejecuta la misma cadena sin comentario.
- **Dependencias:** 001, 015.

#### 017 · Base visual: layout, navegación, tema y componentes (M · Daniel)
- **Nivel:** 1.
- **Objetivo:** interfaz cuidada y coherente sin que cada spec invente su estilo.
- **Alcance:**
  - **Entra:** layout Blade (cabecera, navegación por rol, migas, zona de mensajes); tema de Tailwind (colores, tipografía, espaciado) en un solo archivo; componentes Blade reutilizables (botón, campo con error, tabla, tarjeta, insignia de estado y semáforo, mensaje flash, estado vacío, diálogo de confirmación con `<dialog>`); pantalla de inicio de sesión; páginas 403, 404 y 500; página de muestra de componentes solo en local. Se aplica la skill `modern-web-guidance`.
  - **No entra:** modo oscuro, animaciones, responsividad fina para móvil ni auditoría WCAG completa (012).
- **Cubre:** CU-01 (pantalla); `P§5`, `RS-02`, ADR-007.
- **Componentes:** `vistas-blade`.
- **Aceptación:**
  - la página de muestra enseña todos los componentes con datos de ejemplo;
  - inicio de sesión, 403 y 404 usan el layout y el tema;
  - las vistas no usan colores fuera del tema (sin valores arbitrarios `[#...]`);
  - CSS, JS y fuentes se sirven desde la propia app (sin CDN): la interfaz funciona sin internet.
- **Dependencias:** 001.

#### 018 · Pantallas del recorrido de la demo (M · Erick)
- **Nivel:** 1.
- **Objetivo:** que las pantallas del guion (sección 11) se vean cuidadas y no fallen en vivo.
- **Alcance:**
  - **Entra:** aplicar 017 a las pantallas del recorrido (portafolio y panel, detalle del proyecto con fase e indicador de lo que falta, Inicio, Planificación, Kanban de Ejecución, valor ganado y cambios, Cierre, CMI de proyecto); estados vacíos con la siguiente acción; errores de validación por campo; mensajes de confirmación; navegación guiada por fases. Pantalla a pantalla, a medida que se fusiona cada spec de fase.
  - **No entra:** pantallas fuera del guion ni la auditoría WCAG (012).
- **Cubre:** CU-01, CU-07, CU-09, CU-10, CU-12, CU-13, CU-14, CU-15, CU-17, CU-18, CU-19, CU-20, CU-22, CU-23, CU-24, CU-25, CU-26, CU-28, CU-30, CU-31 (pantallas); `P§5`.
- **Componentes:** `vistas-blade`, `graficas-cmi`, `tablero-kanban`.
- **Aceptación:**
  - cada pantalla del guion usa el layout y los componentes de 017;
  - cada lista del recorrido muestra un estado vacío con la siguiente acción posible;
  - un error de validación se muestra por campo y en español; un 403 muestra la página de error del tema;
  - el guion completo se recorre sin errores 500.
- **Dependencias:** 017 y las specs de fase (002 a 009) de cada pantalla; termina tras 009.

#### 019 · Alertas con Prometheus y Alertmanager (S · Daniel)
- **Nivel:** 2.
- **Objetivo:** alertas de monitoreo (CU-38).
- **Alcance:**
  - **Entra:** reglas de alerta versionadas en Prometheus (tasa de errores y latencia p95 por encima de un umbral; los umbrales se fijan en la spec, `P-13`); servicio `alertmanager` (:9093) en el Compose con su perfil (`S-13`); envío al receptor simulado de 015; validación de las reglas con `promtool` en CI.
  - **No entra:** el despliegue a producción (014).
- **Cubre:** CU-38; `R-011`, `DE-13`, `S-13`, `P-13`.
- **Componentes:** `prometheus-c`, `alertmanager-c`; nodo `alert-prod` (en local, con su perfil).
- **Aceptación:**
  - forzar errores en local (carga de k6 contra una ruta que falla) dispara la alerta, que aparece en Alertmanager y llega al receptor simulado;
  - `promtool check rules` pasa en CI.
- **Dependencias:** 011, 015.

### 7.3 Reparto

> El reparto vigente es el de la sección 3.7 (recorte del 2026-12-07). Esta tabla queda como referencia del reparto original.

El reparto aprovecha las olas de la sección 3.3: Daniel hace la infraestructura, el CI y la base visual mientras espera a que Erick termine 003, y después recorre las fases; Erick hace la plataforma, la observabilidad, los cuadros de mando y el pulido de la demo.

- **Erick: plataforma, medición y demo.** Base, acceso, motor de fases, cuadros de mando, observabilidad, pantallas de la demo y, en el Nivel 3, auditoría WCAG y despliegue.
- **Daniel: infraestructura, CI, base visual y el ciclo de vida PMBOK.** Docker Compose, workflow de CI, base visual, las fases de Inicio a Cierre y las alertas.

| Persona | Specs | Puntos | Nivel 1 | Nivel 2 | Nivel 3 |
|---|---|---|---|---|---|
| Ricardo Espinosa | 000 (S), 013 (M) | 3 | 1 | 2 | 0 |
| Erick Rodas | 001 (S), 002 (M), 003 (L), 005 (M), 018 (M), 010 (L), 011 (L), 012 (M), 014 (M) | 20 | 10 | 6 | 4 |
| Daniel Campoverde | 004 (M), 006 (L), 007 (L), 008 (L), 009 (M), 017 (M), 015 (M), 016 (M), 019 (S) | 20 | 15 | 5 | 0 |

Daniel tiene más Nivel 1 y Erick más Nivel 2 y 3: si se aplica P1 (sección 3.5), parte de las fases pasa a Erick y se equilibra también por nivel.

**Dependencias cruzadas, pocas y conocidas:**
- 001 (Erick) desbloquea 016 y 017 (Daniel).
- 003 (Erick) desbloquea 004 (Daniel).
- 016 (Daniel) desbloquea 011 (Erick).
- 017 (Daniel) desbloquea 018 (Erick), y cada spec de fase de Daniel desbloquea su pantalla en 018.
- 008 (Daniel) desbloquea 010 (Erick).
- 011 (Erick) desbloquea 019 (Daniel).
- 009 y 016 (Daniel) y 011 y 018 (Erick) desbloquean 013 (Ricardo).

Mientras una dependencia no se fusiona, quien espera avanza en `/speckit-specify`, `/speckit-clarify` y `/speckit-plan`, que no necesitan el código de la otra spec.

### 7.4 Issues

Cada spec tiene un issue en GitHub asignado a su responsable, con la etiqueta de su nivel (`nivel-1`, `nivel-2`, `nivel-3`):

| Spec | Nivel | Responsable | Issue |
|---|---|---|---|
| 000 | 1 | Ricardo Espinosa (`ricardofel`) | [#4](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/4) |
| 001 | 1 | Erick Rodas (`ericroco`) | [#5](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/5) |
| 002 | 1 | Erick Rodas (`ericroco`) | [#6](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/6) |
| 003 | 1 | Erick Rodas (`ericroco`) | [#7](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/7) |
| 004 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#8](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/8) |
| 005 | 1 | Erick Rodas (`ericroco`) | [#9](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/9) |
| 006 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#10](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/10) |
| 007 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#11](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/11) |
| 008 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#12](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/12) |
| 009 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#13](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/13) |
| 010 | 2 | Erick Rodas (`ericroco`) | [#14](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/14) |
| 011 | 2 | Erick Rodas (`ericroco`) | [#15](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/15) |
| 012 | 3 | Erick Rodas (`ericroco`) | [#16](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/16) |
| 013 | 2 | Ricardo Espinosa (`ricardofel`) | [#17](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/17) |
| 014 | 3 | Erick Rodas (`ericroco`) | [#18](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/18) |
| 015 | 2 | Daniel Campoverde (`Dacampoverde11`) | [#19](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/19) |
| 016 | 2 | Daniel Campoverde (`Dacampoverde11`) | [#20](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/20) |
| 017 | 1 | Daniel Campoverde (`Dacampoverde11`) | [#21](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/21) |
| 018 | 1 | Erick Rodas (`ericroco`) | [#22](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/22) |
| 019 | 2 | Daniel Campoverde (`Dacampoverde11`) | [#23](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/23) |

---

## 8. Flujo de trabajo

1. **Una rama por spec**, desde `main` actualizado, con el patrón `feat/<id-de-la-spec>-<descripcion-corta>` (por ejemplo `feat/004-fase-inicio`). Si la versión instalada de Spec Kit exige su propio nombre de rama, se comprueba como indica la sección 1 antes de empezar.
2. **Commits claros en español**, en modo imperativo y de un solo tema (por ejemplo `Añade la Policy de acceso por proyecto`). Nada de commits del tipo "cambios" o "wip" en el PR final.
3. **Un PR por spec**, que se rellena con la plantilla `.github/pull_request_template.md`. Lleva qué cambia y por qué, el enlace al issue (`Closes #N`) y los criterios de aceptación de la ficha marcados uno a uno.
4. **Checks en verde antes de fusionar.** Un PR solo se fusiona con todos sus checks de GitHub Actions en verde (el workflow de CI de 016 y, si toca `docs/`, el de fidelidad de diagramas). Cómo ver los resultados:
   - `gh pr checks <número>`: estado de los checks de un PR;
   - `gh run list --branch <rama>` (o `--workflow ci.yml`): últimas ejecuciones;
   - `gh run watch <id>`: seguir una ejecución en vivo hasta que termine;
   - `gh run view <id> --log-failed`: ver solo los pasos que fallaron.
5. **Revisión obligatoria** de al menos otra persona del equipo antes de fusionar.
6. **A `main` solo se llega por PR.** Nadie hace push directo a `main` ni fusiona su propio PR sin revisión.
7. **`docs/` solo cambia en PRs de documentación.** Una spec que cambie la arquitectura actualiza primero `docs/arquitectura.json` y `docs/decisiones-arquitectonicas.md` y luego regenera con `python docs/herramientas/construir.py`, que debe dejar 0 FALLO y 0 AVISO. Un conflicto en un PNG se resuelve regenerando, no a mano (ver `CLAUDE.md`).
8. **Estado de implementación al día.** Cada PR actualiza en la sección 10 las filas de lo que implementa.

---

## 9. Integración continua y cadena de calidad

### 9.1 La cadena del JSON, paso a paso

El CI sigue el proceso «Pipeline de Pull Request», los nodos del diagrama «Entorno efímero de CI» y las dependencias «trigger» de `gha` en `docs/arquitectura.json`, sin pasos añadidos. El JSON y `docs/decisiones-arquitectonicas.md` coinciden en la cadena (ADR-008 y ADR-009).

| Paso del JSON | Herramienta (JSON) | Dónde corre (JSON) | Spec |
|---|---|---|---|
| Ejecutar análisis estático | Laravel Pint + Larastan (`analisis-estatico`) | Runner de GitHub Actions | 016 |
| Ejecutar tests con cobertura | Pest con PCOV (`pruebas`) contra `mongodb (efímera)` | Runner; MongoDB como contenedor en el runner | 016 |
| Analizar calidad y cobertura; ¿Quality Gate aprobado? | SonarQube Community (`sonarqube-c`) | `sonarqube (efímero) :9000`, contenedor en el runner | 016 |
| Marcar check fallido y bloquear merge | GitHub Actions y la protección de rama | GitHub | 016 y 9.3 |
| Levantar entorno efímero y ejecutar prueba de carga | `app (efímera)` y k6 (`prueba-carga`) | Contenedores en el runner | 011 |
| Recoger métricas | Prometheus (`prometheus-c`), modo pull | `prometheus (efímero)` en el runner | 011 |
| Exportar panel de Grafana | Grafana (`grafana-c`) | `grafana (efímero) :3000` en el runner | 011 |
| Publicar comentario en el PR | GitHub Actions (API de GitHub) | Runner → GitHub «HTTPS (API)» | 016 (tests, cobertura, Quality Gate) y 011 (métricas y captura) |
| Despliegue a producción (otro proceso del JSON) | GitHub Actions, runner autohospedado, `docker compose pull` y `up` | Host de producción | 014 (Nivel 3) |
| Emitir alerta de monitoreo (CU-38) | Prometheus y Alertmanager | Compose, con su perfil | 019 |

**Disparadores:** el workflow de 016 corre en `pull_request` hacia `main` (la cadena completa y el comentario) y en `push` a `main` (la misma cadena, sin comentario, porque no hay PR). El despliegue es otro workflow (014) y solo corre en `main`.

**Versiones:** PHP 8.4, Laravel 13, MongoDB 8.0 y Pest, las mismas que en local (sección 12.1).

### 9.2 ¿Se puede hacer todo gratis con GitHub?

Sí, nada del diseño exige un servicio de pago:
- El repositorio es **público**, así que los runners alojados por GitHub no gastan minutos de pago.
- SonarQube Community, Prometheus, Grafana, Alertmanager, k6 y el simulador de correo son gratuitos y corren como contenedores en el runner o en el Compose.
- El runner autohospedado (014) es gratuito; el registro de contenedores de GitHub es gratuito para imágenes públicas.
- Límites ya aceptados en el md: SonarQube Community no analiza PR por separado y el servidor efímero desaparece al terminar el job, así que el «enlace» del Quality Gate es el informe adjunto como artefacto (ADR-008, `DE-12`, `S-14`). El panel de Grafana efímero tampoco sobrevive al job: en el comentario va una captura (ADR-009, `P-21`).

### 9.3 Protección de rama

El repositorio es público, y con el plan gratuito de GitHub la protección de rama y las reglas de rama (rulesets) están disponibles en repositorios públicos. Hoy `main` **no está protegida**. No se configura sin la aprobación de Ricardo. La propuesta es activarla cuando el workflow de 016 esté en `main`: exigir PR, una revisión y los checks del workflow de CI en verde, y no permitir push directo.

### 9.4 Fidelidad de los diagramas en los PR de `docs/`

`.github/workflows/fidelidad-diagramas.yml` corre en cada PR que toca `docs/`. Ejecuta `python docs/herramientas/construir.py --sin-img` con Python 3.11 y falla si hay algún FALLO o AVISO de fidelidad. El único aviso tolerado es el de casos de uso sin escenario de secuencia, aceptado a la espera de lo que decida el docente.

---

## 10. Estado de implementación

Para explicar con honestidad al profesor qué está hecho. **Diseñado** indica dónde está en `docs/`; **Implementado** se actualiza en cada PR (sección 8); **En la demo** indica si sale en el guion de la sección 11. Con la spec 001 está la base: Laravel 13 y MongoDB en Docker Compose, la página de estado y las herramientas de calidad en local. Con la spec 002, el acceso: sesión, recuperación de contraseña, gestión de usuarios, aislamiento por proyecto (Policies) y bitácora de auditoría. Con la spec 003, el portafolio, el equipo de cada proyecto y el motor de fases con aprobación. Con la spec 005, el CMI básico de proyecto y de portafolio. Con la spec 011, la observabilidad: métricas de la app en Prometheus, el panel de rendimiento en Grafana y, en cada PR, una prueba de carga cuyas cifras salen en el comentario. Con la spec 007, que en el recorte absorbe la 008, la Ejecución y el Seguimiento y control: tareas en un Kanban con horas y costos, entregables con la conformidad del cliente, incidentes, valor ganado con cortes diarios, solicitudes de cambio que versionan las líneas base y el seguimiento de los riesgos.

**Casos de uso**

| Caso de uso | Spec | Nivel | Diseñado | Implementado | En la demo |
|---|---|---|---|---|---|
| CU-01 Iniciar sesión | 002, 017 | 1 | casos de uso y secuencia BCE | sí (002 y 017) | sí |
| CU-02 Recuperar contraseña | 002 | 1 | casos de uso | sí (002); el correo va al registro hasta 015 | no |
| CU-03 Gestionar usuarios | 002 | 1 | casos de uso | sí (002) | no |
| CU-04 Consultar bitácora de auditoría | 002 | 1 | casos de uso | sí (002) | no |
| CU-05 Configurar catálogos y plantillas | 003 | 1 | casos de uso | sí (003): entregables obligatorios por fase | no |
| CU-06 Configurar indicadores y umbrales | 010 | 2 | casos de uso | no: en el recorte los umbrales siguen en `config/indicadores.php` | no |
| CU-07 Registrar proyecto | 003 | 1 | casos de uso | sí (003) | sí |
| CU-08 Asignar gerente | 003 | 1 | casos de uso | sí (003) | sí |
| CU-09 Consultar portafolio | 003 | 1 | casos de uso | sí (003): filtros por fase, gerente y estado | sí |
| CU-39 Gestionar miembros del proyecto | 003 | 1 | casos de uso | sí (003) | no |
| CU-10 Proponer avance de fase | 003 | 1 | casos de uso y secuencia BCE | sí (003) | sí |
| CU-11 Verificar entregables obligatorios | 003 | 1 | casos de uso | sí (003); el gerente los marca a mano hasta que 004 a 009 los conecten | sí |
| CU-12 Aprobar avance de fase | 003 | 1 | casos de uso | sí (003) | sí |
| CU-13 Elaborar acta de constitución | 004 | 1 | casos de uso y secuencia BCE | sí (004) | sí |
| CU-14 Registrar interesados | 004 | 1 | casos de uso | sí (004) | sí |
| CU-15 Aprobar acta de constitución | 004 | 1 | casos de uso | sí (004) | sí |
| CU-16 Elaborar plan del proyecto | 006 | 1 | casos de uso | sí (004): enfoque, comunicaciones, criterios, RACI, EDT, cronograma y presupuesto; no | sí |
| CU-17 Gestionar riesgos | 006 | 1 | casos de uso | sí (004) | sí |
| CU-41 Proponer líneas base | 006 | 1 | casos de uso | sí (004) | sí |
| CU-18 Aprobar líneas base | 006 | 1 | casos de uso | sí (004) | sí |
| CU-19 Gestionar tareas | 007 | 1 | casos de uso | sí (007): Kanban de tres columnas con responsable, fechas y avance | sí |
| CU-40 Actualizar mis tareas | 007 | 1 | casos de uso | no: en el recorte solo el gerente mueve las tareas; el equipo las ve | no |
| CU-20 Registrar horas y costos reales | 007 | 1 | casos de uso | sí (007) | sí |
| CU-21 Registrar incidentes | 007 | 1 | casos de uso | sí (007) | no |
| CU-22 Presentar entregable | 007 | 1 | casos de uso | sí (007) | sí |
| CU-23 Registrar conformidad del cliente | 007 | 1 | casos de uso | sí (007): aceptación o rechazo con motivo y evidencia | sí |
| CU-24 Calcular valor ganado | 008 | 1 | casos de uso y secuencia BCE | sí (007): un corte al día con PV, EV, AC, índices y semáforo de CPI y SPI | sí |
| CU-25 Proponer solicitud de cambio | 008 | 1 | casos de uso | sí (007) | sí |
| CU-26 Aprobar solicitud de cambio | 008 | 1 | casos de uso y secuencia BCE | sí (007): al aprobar nace la versión siguiente de la línea base | sí |
| CU-27 Registrar lecciones aprendidas | 008 | 1 | casos de uso | no | no |
| CU-28 Cerrar proyecto | 009 | 1 | casos de uso y secuencia BCE | sí (009) | sí |
| CU-29 Generar informe final | 009 | 1 | casos de uso | sí (009) | sí |
| CU-30 Consultar CMI de proyecto | 005, 010 | 1 | casos de uso y secuencia BCE | sí (005 y 010): fase, días, entregables y salud; las 4 perspectivas con CPI, SPI, EAC, VAC, entregables, incidentes, cambios, riesgos y lecciones | sí |
| CU-31 Consultar CMI de portafolio | 005, 010 | 1 | casos de uso | sí (005 y 010): por fase, por gerente, por salud, alertas, ranking de salud y presupuesto total frente al ejecutado | sí |
| CU-32 Exportar cuadro de mando | 010 | 2 | casos de uso | sí (010): PDF con la impresión del navegador; sin Excel | no |
| CU-33 Verificar Pull Request | 016, 011 | 2 | casos de uso y secuencia BCE | sí (016 y 011): cada PR pasa la cadena de calidad y la medición de rendimiento | sí |
| CU-34 Evaluar Quality Gate | 016 | 2 | casos de uso | sí (016): SonarQube efímero en CI con Quality Gate bloqueante | sí |
| CU-35 Medir rendimiento en entorno efímero | 011 | 2 | casos de uso | sí (011): entorno temporal `pmbok-ci`, carga con k6 y métricas desde Prometheus | sí |
| CU-36 Publicar comentario de resultados | 016, 011 | 2 | casos de uso | sí (016 y 011): un solo comentario con la calidad, las 4 métricas de rendimiento y la captura del panel | sí |
| CU-37 Desplegar a producción | 014 | 3 | casos de uso | no | no |
| CU-38 Emitir alerta de monitoreo | 019 | 2 | casos de uso | no | sí, si 019 está hecho |

**Componentes**

| Componente | Spec | Nivel | Diseñado | Implementado | En la demo |
|---|---|---|---|---|---|
| Vistas Blade (`vistas-blade`) | 017, 018 | 1 | componentes y despliegue | base visual común (017): layout, tema, navegación, componentes y pantallas de acceso, usuarios, bitácora, proyectos, fases y CMI; pantallas de Ejecución y de Seguimiento y control (007); faltan las de Inicio, Planificación y Cierre | sí |
| Gráficas del CMI (`graficas-cmi`) | 005 | 1 | componentes y despliegue | parcial (005): barras en HTML y CSS con la cifra en texto; Chart.js cuando la 017 traiga Vite | sí |
| Tablero Kanban (`tablero-kanban`) | 007 | 1 | componentes y despliegue | sí (007): tres columnas en Blade, sin JavaScript | sí |
| Diagrama de Gantt (`diagrama-gantt`) | 006 (Nivel 3) | 3 | componentes y despliegue | no | no |
| Controladores (`controladores`) | 001 | 1 | componentes y despliegue | `EstadoController` (001); sesión, contraseña, inicio, usuarios, bitácora y ficha mínima de proyecto (002); Ejecución, Seguimiento, tareas, cortes, cambios, entregables, incidentes y riesgos (007) | sí |
| Form Requests (`form-requests`) | 002 | 1 | componentes y despliegue | sí (002 y 007): acceso, usuarios, filtros de la bitácora y los formularios de la Ejecución y del Seguimiento | sí |
| Autenticación (`autenticacion`) | 002 | 1 | componentes y despliegue | sí (002): sesión con límite de intentos, recuperación de contraseña y comando del primer Superadmin | sí |
| Policies y Gates (`policies`) | 002 | 1 | componentes y despliegue | sí (002): `ProyectoPolicy` (matriz de ADR-003), `UsuarioPolicy` y `RegistroAuditoriaPolicy` | sí |
| Servicio de fases (`svc-fases`) | 003 | 1 | componentes y despliegue | sí (003): `App\Services\Fases` (proponer, aprobar, rechazar, marcar entregables) | sí |
| Servicio de EVM (`svc-evm`) | 008 | 1 | componentes y despliegue | sí (007): `App\Services\ValorGanado` con umbrales en `config/indicadores.php` | sí |
| Servicio de indicadores (`svc-indicadores`) | 005 | 1 | componentes y despliegue | sí (005): `App\Services\Indicadores` con umbrales en `config/indicadores.php` | sí |
| Servicio de líneas base y cambios (`svc-lineas-base`) | 006 | 1 | componentes y despliegue | sí (004 y 007): líneas base iniciales en `PlanificacionDelProyecto` (004); solicitudes de cambio y versiones en `ControlDeCambios` (007) | sí |
| Servicio de auditoría (`svc-auditoria`) | 002 | 1 | componentes y despliegue | sí (002): `Auditoria::registrar` y `consultar` | sí |
| Servicio de exportación (`svc-exportacion`) | 010 | 2 | componentes y despliegue | parcial (010): impresión del navegador con estilos `@media print` | no |
| Generador de PDF (`generador-pdf`) | 010 | 2 | componentes y despliegue | no | no |
| Generador de Excel (`generador-excel`) | 010 (Nivel 3) | 3 | componentes y despliegue | no | no |
| Exportador de métricas (`exportador-metricas`) | 011 | 2 | componentes y despliegue | sí (011): `App\Services\Metricas` y `GET /metrics`, solo para la red interna | sí |
| Modelos (`modelos`) | 001 | 1 | componentes y despliegue | `Usuario`, `Membresia` y `RegistroAuditoria` (002); `Proyecto` con sus fases embebidas y `PlantillaFase` (003); las clases de Inicio a Cierre con sus colecciones, índices y fábricas, y el acta, los interesados, el plan y el informe final embebidos en `Proyecto` (020) | sí |
| MongoDB (`mongodb`) | 001 | 1 | componentes y despliegue | sí (001): MongoDB 8.0 en Compose, conexión por defecto y base de pruebas | sí |
| GitHub Actions (`gha`) | 016 | 2 | componentes y despliegue | sí (016 y 011): `.github/workflows/ci.yml` | sí |
| Análisis estático (`analisis-estatico`) | 016 | 2 | componentes y despliegue | sí (001 en local, 016 en CI): Pint y Larastan | sí |
| Pruebas automatizadas (`pruebas`) | 016 | 2 | componentes y despliegue | sí (001 en local, 016 en CI): Pest con PCOV | sí |
| Prueba de carga (`prueba-carga`) | 011 | 2 | componentes y despliegue | sí (011): k6 con `docker/k6/carga.js` y `.github/scripts/prueba-carga.sh` | sí |
| SonarQube (`sonarqube-c`) | 015, 016 | 2 | componentes y despliegue | sí (015 en local, 016 efímero en CI) | sí |
| Prometheus (`prometheus-c`) | 015, 011 | 2 | componentes y despliegue | sí (015 y 011): en Compose y recogiendo `/metrics` de la app | sí |
| Grafana (`grafana-c`) | 015, 011 | 2 | componentes y despliegue | sí (015 y 011): panel «Rendimiento de la aplicación» versionado; en CI, captura con su renderizador | sí |
| Alertmanager (`alertmanager-c`) | 019 | 2 | componentes y despliegue | no | sí, si 019 está hecho |

---

## 11. Guion de demo y plan B

### 11.1 Guion (unos 7 minutos y medio)

Antes de la llamada: `docker compose up -d` ya en marcha, datos de la demo reiniciados, un navegador con una pestaña por rol (Superadmin, gerente y Aprobador) y la terminal con `gh` abierta. Un PR de demostración ya abierto con su CI terminado y otro con un test roto.

| # | Tiempo | Pantalla y acción | Casos de uso |
|---|---|---|---|
| 1 | 0:45 | `docker compose ps` con todos los servicios en marcha. Inicio de sesión como Superadmin. Panel del portafolio con proyectos en todas las fases y sus semáforos. | CU-01, CU-09, CU-31 |
| 2 | 0:30 | Registrar un proyecto nuevo y asignarle un gerente. | CU-07, CU-08 |
| 3 | 1:15 | Como gerente, en el proyecto nuevo (Inicio): elaborar el acta y registrar un interesado. Proponer el avance con un obligatorio pendiente: el sistema lo impide y dice qué falta. Completar y proponer. Como Aprobador, aprobar el acta y el avance. | CU-13, CU-14, CU-15, CU-10, CU-11, CU-12 |
| 4 | 0:45 | Proyecto precargado en Planificación: plan con EDT y cronograma en tabla, riesgos con severidad calculada; proponer líneas base y aprobarlas. | CU-16, CU-17, CU-41, CU-18 |
| 5 | 0:45 | Proyecto precargado en Ejecución: mover una tarea en el Kanban, registrar horas y costo, presentar un entregable y registrar la conformidad del cliente. | CU-19, CU-20, CU-22, CU-23 |
| 6 | 1:00 | Proyecto precargado en Seguimiento y control: valor ganado con semáforos y CMI del proyecto. Proponer una solicitud de cambio, aprobarla y ver la nueva versión de la línea base en el historial. | CU-24, CU-25, CU-26, CU-30 |
| 7 | 0:30 | Proyecto precargado listo para cerrar: cerrar, ver el informe final y comprobar que queda en solo lectura. | CU-28, CU-29 |
| 8 | 1:00 | CI: `gh run list` y la pestaña Checks del PR de demostración; el comentario automático con tests, cobertura, Quality Gate y métricas con la captura de Grafana; el otro PR con el test roto, en rojo y sin poder fusionarse. | CU-33, CU-34, CU-35, CU-36 |
| 9 | 1:00 | SonarQube local (`:9000`) con el proyecto analizado. Grafana (`:3000`) con el panel mientras corre una carga de k6 local. Si 019 está hecho: la alerta en Alertmanager y en el receptor simulado. | CU-34, CU-35, CU-38 |

### 11.2 Plan B

- **Todo en local, sin internet:** imágenes descargadas con `docker compose pull` el día antes; CSS, JS y fuentes servidos por la app (017, sin CDN); correo y alertas al simulador de 015. Ningún servicio externo real interviene en el recorrido.
- **Datos precargados:** los seeders de 013 dejan un proyecto en cada fase, así que si un paso falla en vivo se salta al proyecto precargado del paso siguiente. El comando de reinicio (013) restaura los datos en segundos si algo queda a medias.
- **Si cae GitHub o la red durante la llamada:** capturas y una grabación previas del CI (`gh run list`, Checks, comentario del PR) y la misma cadena ejecutada en local: Pint, Larastan y Pest dentro del contenedor y el análisis contra el SonarQube local.
- **Si falla la app en vivo:** grabación completa del guion hecha en el ensayo (013), lista para compartir en lugar de la pantalla en vivo.
- **Lista de comprobación previa:** `docker compose ps` todo en marcha; inicio de sesión de los tres roles; Grafana con datos; SonarQube con el último análisis; PR de demostración con su comentario; grabación de respaldo a mano.

---

## 12. Decisiones y pendientes de esta revisión

### 12.1 Versiones verificadas (2026-12-03)

| Pieza | Versión | Compatibilidad comprobada | Fuente |
|---|---|---|---|
| Laravel | 13 (última estable) | PHP 8.3 a 8.5 | laravel.com/docs/releases |
| PHP | 8.4 | Admitida por Laravel 13; mínima de Pest | idem y pestphp.com/docs/installation |
| `mongodb/laravel-mongodb` | 5.x (5.12 o superior) | Laravel 13 desde 5.7; `php` ^8.2; extensión `mongodb` ^1.21 o ^2 | packagist.org/packages/mongodb/laravel-mongodb y su página de compatibilidad en mongodb.com |
| Extensión `mongodb` de PHP | 2.x | PHP 8.4 y MongoDB 8.0 con soporte completo | pecl.php.net/package/mongodb y la página de compatibilidad de la librería PHP en mongodb.com |
| MongoDB | 8.0 | Soportada por la extensión 2.x; `laravel-mongodb` no publica tabla propia de servidor y hereda la de la extensión | idem |
| Pest | Pest 5, la versión actual según su web | Requiere PHP 8.4 o superior | pestphp.com/docs/installation |

Nota: con PHP 8.3, Laravel 13 funcionaría pero Pest no; por eso PHP 8.4 es la mínima del proyecto.

### 12.2 Decisiones confirmadas (2026-12-06)

Estas decisiones no estaban definidas en el repositorio. Ricardo las confirmó el 2026-12-06 y el plan las aplica:

| # | Decisión | Alternativa descartada | Afecta a |
|---|---|---|---|
| D1 | Frontend: Tailwind compilado con Vite (Node solo en la etapa de build de la imagen), JS mínimo con `<dialog>` y popover nativos, inicio de sesión con el guard de sesión de Laravel, sin starter kit. | Añadir Alpine.js, o el starter kit de Livewire. | 001, 017, 018 |
| D2 | Alertas (CU-38) en el Nivel 2; Gantt, Excel y despliegue (CU-37) en el Nivel 3. | Las cuatro en el Nivel 3, o las cuatro en el Nivel 2. | 019, 014, 3.1 |
| D3 | Sistemas externos simulados: Mailpit recibe en local los correos de recuperación (`P-06`) y las alertas (`P-13`); la captura de Grafana en CI con el renderizador de imágenes de Grafana (`P-21`); la imagen de la app en el registro de contenedores de GitHub (`P-25`). | Sin contenedores nuevos: correo con el driver `log`, alertas a un webhook de prueba, sin captura en CI. | 002, 011, 014, 015, 019 |

Mailpit y el renderizador de Grafana son contenedores que `docs/arquitectura.json` no tenía, y D2 lleva Alertmanager también al entorno local. Se añaden al JSON y al md en un PR de documentación aparte, como manda `CLAUDE.md`; este plan no toca `docs/`.

### 12.3 Rótulos «fuera de los 3 días» que quedan en `docs/`

El plan ya no usa días. En `docs/` siguen estos rótulos, que no se tocan aquí y se pueden actualizar en un PR de documentación:
- `docs/arquitectura.json`: el detalle de los componentes `diagrama-gantt`, `generador-excel` y `alertmanager-c`; los nodos de despliegue `host-prod`, `alert-prod` y `runner-auto`; el nombre del proceso «Despliegue a producción (fuera de los 3 días)». Salen en los diagramas de componentes, de despliegue de producción y de actividades.
- `docs/decisiones-arquitectonicas.md`: el supuesto de «3 personas en unos 3 días» del contexto, ADR-007, ADR-009, `DE-09`, `DE-11`, `S-11`, las filas de CU-37 y CU-38 y las tablas de componentes y despliegue.
