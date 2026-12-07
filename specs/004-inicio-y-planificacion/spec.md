# Especificación: Fase de Inicio y Planificación (spec 004)

**Rama**: `feat/004-inicio-y-planificacion`

**Creada**: 2026-12-07

**Estado**: En progreso

**Nivel**: 1 · **Tamaño**: M · **Responsable**: Daniel Campoverde · **Issues**: #8 y #10

**Depende de**: 020 (modelo de datos de las fases) y 017 (base visual)

**Entrada**: ficha 004 (recorte del 2026-12-07, sección 3.7 de `plan.md`): une las fichas 004 (Inicio) y 006 (Planificación y líneas base) en la versión necesaria para el recorrido de la demo y los criterios de aceptación, sin vista Gantt.

**Cubre**: CU-13, CU-14, CU-15, CU-16, CU-17, CU-18, CU-41; `R-004`, `R-006`, `DE-02`; escenarios ESC-04; dominios Interesados, Enfoque de desarrollo y ciclo de vida, Planificación, Equipo e Incertidumbre.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Acta de constitución e interesados en Inicio (Prioridad: P1)

El gerente asignado elabora y actualiza el acta de constitución del proyecto y registra a los interesados con su poder, interés y estrategia. El Aprobador revisa el acta y la aprueba con un comentario. Al aprobar el acta y registrar al menos un interesado, quedan completados los entregables obligatorios de Inicio.

**Prueba independiente**: con un proyecto en Inicio y un Aprobador, redactar el acta, registrar un interesado, aprobar el acta y comprobar que los entregables `acta-de-constitucion` y `registro-de-interesados` están completados y auditados.

**Escenarios de aceptación**:

1. **Dado** un gerente asignado en fase Inicio en curso, **cuando** guarda el acta con datos válidos, **entonces** se guarda embebida en `proyectos.acta`, sin aprobar, y se audita con valor anterior y nuevo.
2. **Dado** un acta con datos inválidos (campos vacíos, presupuesto ≤ 0 o fecha fin anterior a fecha inicio), **cuando** intenta guardarla, **entonces** se muestran errores por campo en español.
3. **Dado** un acta redactada y un Aprobador del proyecto, **cuando** aprueba el acta con un comentario, **entonces** el acta queda aprobada con fecha, usuario y comentario, se audita y se marca `acta-de-constitucion` como completado.
4. **Dado** el gerente, el Superadmin o un Miembro, **cuando** intenta aprobar el acta, **entonces** recibe 403.
5. **Dado** un gerente en Inicio, **cuando** agrega, edita o elimina interesados, **entonces** se muestran en la tabla y en la matriz de poder/interés 2 × 2, se audita cada cambio y `registro-de-interesados` refleja si hay al menos un interesado.

---

### Historia 2 - Plan del proyecto, RACI y registro de riesgos en Planificación (Prioridad: P1)

El gerente asignado define el enfoque de desarrollo (Predictivo, Ágil o Híbrido), el plan de comunicaciones y los criterios de calidad; arma la matriz RACI por actividades y responsables; y gestiona el registro de riesgos con probabilidad (1–5), impacto (1–5) y cálculo automático de severidad (`probabilidad × impacto`) y nivel (`Baja`, `Media`, `Alta`).

**Prueba independiente**: con un proyecto en Planificación, guardar el plan, agregar una asignación RACI y un riesgo (probabilidad 4, impacto 5 → severidad 20, Alta), y verificar que `plan-del-proyecto`, `matriz-raci` y `registro-de-riesgos` quedan marcados como completados.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Planificación en curso, **cuando** el gerente guarda el enfoque, plan de comunicaciones y al menos un criterio de calidad, **entonces** se guarda en `proyectos.plan`, se audita y se marca `plan-del-proyecto`.
2. **Dado** un proyecto en Planificación, **cuando** el gerente añade o quita asignaciones RACI, **entonces** se actualizan en `proyectos.plan.raci`, se audita y `matriz-raci` refleja si hay al menos una fila.
3. **Dado** un proyecto en Planificación, **cuando** el gerente registra, edita o quita riesgos con probabilidad e impacto de 1 a 5, **entonces** se calcula la severidad (`probabilidad × impacto`) y el nivel, se audita y `registro-de-riesgos` refleja si hay al menos un riesgo.

---

### Historia 3 - Líneas base iniciales (Alcance, Cronograma y Costo) y aprobación (Prioridad: P1)

El gerente asignado elabora las propuestas iniciales (versión 1) de las tres líneas base: Alcance (EDT/backlog como lista con tipo y prioridad), Cronograma (actividades e hitos en tabla) y Costo (presupuesto por partidas con total BAC). Un Aprobador las aprueba; una vez aprobada una línea base, no puede editarse directamente.

**Prueba independiente**: proponer elementos de alcance, actividades/hitos de cronograma y partidas de costo; aprobar las líneas base como Aprobador; verificar que `vigente = true`, `fecha_aprobacion` tiene fecha, `lineas-base-aprobadas` queda completado y cualquier intento posterior de editar directamente una línea base aprobada es rechazado.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Planificación sin línea base aprobada de ese tipo, **cuando** el gerente agrega o quita elementos de EDT, actividades/hitos o partidas de presupuesto, **entonces** se guardan en la versión 1 sin aprobar (`fecha_aprobacion = null`) y se audita.
2. **Dado** las propuestas listas y un Aprobador, **cuando** aprueba las líneas base, **entonces** quedan `vigente = true` con `fecha_aprobacion`, se auditan y se marca `lineas-base-aprobadas` cuando las tres están aprobadas.
3. **Dado** una línea base ya aprobada, **cuando** el gerente intenta editarla o agregar/quitar ítems directamente, **entonces** el sistema lo rechaza con un error de validación indicando que solo puede modificarse mediante solicitud de cambio.
4. **Dado** quien no tiene acceso al proyecto o no tiene permiso (`update` / `aprobar`), **cuando** intenta consultar o modificar Inicio o Planificación, **entonces** recibe 403 (o 404 si el recurso pertenece a otro proyecto).

## Requisitos funcionales

- **FR-001**: Todas las rutas requieren sesión y usuario activo (`auth`, `activo`) y autorización por `ProyectoPolicy` (`view`, `update`, `aprobar`).
- **FR-002**: Ninguna acción de escritura se permite sobre un proyecto archivado (`estaArchivado()`) ni cuando está pendiente de aprobación de avance de fase (`PendienteAprobacion`), ni fuera de la fase correspondiente (`Inicio` para acta e interesados; `Planificacion` para plan, RACI, riesgos y líneas base iniciales).
- **FR-003**: Toda creación, modificación, eliminación y aprobación queda en `Auditoria::registrar` con valor anterior y nuevo.
- **FR-004**: El marcado de entregables obligatorios llama a `Fases::marcarEntregable` de forma segura si la fase actual conserva la clave configurada.
- **FR-005**: Todas las vistas usan `<x-layout>` y los componentes de la spec 017, sin valores arbitrarios de color ni CDN, con estados vacíos y errores por campo en español.
