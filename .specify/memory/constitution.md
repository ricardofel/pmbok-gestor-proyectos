# Constitución del Gestor de proyectos de software PMBOK

Principios no negociables que cumplen todas las specs, sus planes y su código. Fuente: `plan.md`
(sección 2.1) y la arquitectura de `docs/` (`docs/arquitectura.json` y
`docs/decisiones-arquitectonicas.md`).

## Core Principles

### I. Marco PMBOK 7.ª edición

- El ciclo de vida del proyecto es Inicio → Planificación → Ejecución → Seguimiento y control →
  Cierre, en ese orden.
- Cada entregable se asocia a uno o más de los 8 dominios de desempeño del PMBOK 7 (interesados,
  equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega,
  medición, incertidumbre). No se estructura el trabajo por los procesos ni las áreas de
  conocimiento de la 6.ª edición.
- No se avanza de fase sin los entregables obligatorios completos y una aprobación registrada.

Razón: es el marco que exige el enunciado y el que da sentido al motor de fases.

### II. Aislamiento por proyecto y mínimo privilegio

- El Superadmin (líder de la PMO) ve todo el portafolio. El gerente de proyecto solo ve y gestiona
  los proyectos que tiene asignados. Aprobador y Miembro actúan solo en los proyectos de los que son
  miembros.
- Toda consulta y toda acción se autoriza por proyecto con Policies y Gates de Laravel.
- Cada regla de autorización tiene un test que comprueba el acceso permitido y el denegado (403).

Razón: el aislamiento entre proyectos es un requisito obligatorio del enunciado.

### III. Trazabilidad

- Toda acción relevante queda en la bitácora de auditoría: quién, qué, cuándo, valor anterior y
  valor nuevo.
- Las líneas base solo cambian mediante solicitudes de cambio aprobadas. Cada cambio aprobado crea
  una versión nueva y conserva el historial (ADR-005).

Razón: sin trazabilidad no hay control de cambios ni auditoría que mostrar.

### IV. Test-first (NO NEGOCIABLE)

- Los tests se escriben antes de la implementación y fallan antes de que exista el código.
- La cobertura es ≥ 80 % en Services y Policies.
- Los cálculos de EVM y de KPIs se prueban con casos numéricos conocidos.

Razón: los cálculos y la autorización son la parte que más se evalúa y la que más se rompe.

### V. Calidad continua

- Cada Pull Request hacia `main` y cada push a `main` ejecutan la cadena de calidad de
  `docs/arquitectura.json`: análisis estático (Laravel Pint y Larastan), tests con cobertura
  (Pest), SonarQube con Quality Gate bloqueante y, cuando exista, métricas con Prometheus y un
  panel de Grafana.
- Cada PR recibe un comentario automático con los resultados.
- Un PR no se fusiona con checks en rojo.

Razón: es la cadena de calidad que pide el profesor y que se enseña en la demo.

### VI. Usabilidad y presentación

- La interfaz está en español, es coherente (un layout, un tema y componentes reutilizables de la
  base visual) y guía al usuario por las fases.
- Las pantallas del recorrido de la demo tienen estados vacíos con la siguiente acción posible y
  mensajes de error claros por campo.
- La interfaz funciona sin internet: CSS, JavaScript y fuentes se sirven desde la propia app.
- La auditoría completa con las heurísticas de Nielsen y WCAG 2.2 AA es una spec de Nivel 3
  (012). Hasta entonces, ninguna vista nueva puede impedir el uso con teclado ni ocultar el foco.

Razón: la solución se juzga en una demo en vivo; lo que no se ve en ella es refinamiento.

### VII. Arquitectura MVC simple en Laravel

- Controllers delgados, Policies para la autorización, Form Requests para la validación y Services
  para la lógica de negocio (EVM, KPIs, fases, líneas base, auditoría).
- MongoDB como base de datos con el paquete oficial `mongodb/laravel-mongodb`.
- No se añaden dependencias, servicios ni capas sin justificarlos en el plan de la spec. Lo que
  cambie la arquitectura se actualiza antes en `docs/arquitectura.json` y
  `docs/decisiones-arquitectonicas.md`.

Razón: la arquitectura documentada es la que se implementa y se defiende.

### VIII. Specs pequeñas e incrementales

- Cada spec produce valor utilizable y demostrable con datos semilla.
- El trabajo se ordena por niveles y dependencias, no por fechas: Nivel 1 (recorrido principal),
  Nivel 2 (infraestructura y cadena de calidad), Nivel 3 (lo marcado para el final y los
  refinamientos). Si falta tiempo, se sacrifica de abajo hacia arriba.

Razón: con poco tiempo, solo se entrega bien lo que se construye en incrementos cerrados.

## Restricciones técnicas

- Stack (verificado el 2026-12-03, `plan.md` sección 12.1): Laravel 13 sobre PHP 8.4 con PHP-FPM;
  MongoDB 8.0 con `mongodb/laravel-mongodb` 5.x (5.12 o superior) y la extensión `mongodb` 2.x;
  Pest con PCOV.
- Frontend: vistas Blade con Tailwind CSS compilado con Vite, JavaScript mínimo con `<dialog>` y
  popover nativos, Chart.js para los cuadros de mando y SortableJS para el Kanban. Inicio de sesión
  con el guard de sesión de Laravel, sin starter kit.
- Entorno: Docker Compose levanta con un solo comando la app, MongoDB, SonarQube, Prometheus,
  Grafana, Alertmanager (con su perfil) y Mailpit, que simula los sistemas externos de correo y de
  receptor de alertas.
- Solo herramientas gratuitas, sin claves de pago ni tarjeta. La demo no depende de internet ni de
  servicios externos reales.

## Flujo de desarrollo y puertas de calidad

- Cada spec recorre el ciclo de Spec Kit (`plan.md`, sección 1) y vive en su rama
  `feat/<id>-<descripcion-corta>` con un PR propio que cierra su issue.
- Para fusionar: checks de GitHub Actions en verde, Quality Gate de SonarQube aprobado, criterios
  de aceptación de la ficha marcados y revisión de al menos otra persona. A `main` solo se llega
  por PR.
- `docs/` solo cambia en PRs de documentación, y `python docs/herramientas/construir.py` debe dejar
  0 FALLO y 0 AVISO.

## Governance

- Esta constitución prevalece sobre cualquier otra práctica del proyecto. `/speckit-plan` la
  comprueba en cada spec y un plan que la incumpla no se implementa.
- Se modifica solo por PR, con la revisión de otra persona y el motivo del cambio en la
  descripción.
- Versionado semántico: MAJOR si se elimina o se redefine un principio, MINOR si se añade un
  principio o una sección, PATCH si solo se aclara la redacción.
- La plantilla de PR (`.github/pull_request_template.md`) recoge las comprobaciones que verifican
  el cumplimiento. La guía de trabajo diaria está en `CLAUDE.md` y en `plan.md`.

**Version**: 1.0.0 | **Ratified**: 2026-12-06 | **Last Amended**: 2026-12-06
