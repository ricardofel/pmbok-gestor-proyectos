# Feature Specification: Modelo de datos de las fases

**Feature Branch**: `feat/020-modelo-de-datos`

**Created**: 2026-12-07

**Status**: Draft

**Input**: User description: "Spec nueva del recorte del 2026-12-07 (plan.md, sección 3.7, propuesta P1). Crear los modelos, enumerados, colecciones e índices de las clases de Inicio a Cierre de docs/arquitectura.json, tal como los reparte ADR-002 (lo embebido en proyectos y las colecciones propias), con sus fábricas para las pruebas y sin pantallas. Así las specs 004 (Inicio y Planificación), 007 (Ejecución y Seguimiento), 009 (Cierre) y 010 (CMI) trabajan en paralelo sobre el mismo modelo."

## User Scenarios & Testing *(mandatory)*

Los usuarios de esta spec son las personas del equipo que implementan las specs de fase. Ninguna pantalla cambia.

### User Story 1 - Un modelo común para las specs de fase (Priority: P1)

Quien implementa la 004, la 007, la 009 o la 010 encuentra ya creados:
- los datos de cada entidad del ciclo de vida, con sus campos y sus valores posibles;
- dónde se guarda cada una, con los índices que piden sus consultas.

Así no tiene que esperar a la spec anterior ni inventar un formato que choque con el de otra persona.

**Why this priority**: es lo que rompe la cadena de fases y permite trabajar en paralelo (P1 del plan).

**Independent Test**: en una base vacía, al preparar la base de datos existen las 9 colecciones con sus índices. Cada entidad se guarda y se vuelve a leer con sus campos y sus valores posibles, y sale en la lista de su proyecto y no en la de otro.

**Acceptance Scenarios**:

1. **Given** una base de datos vacía, **When** se prepara, **Then** existen las colecciones de líneas base, tareas, registros de horas, incidentes, entregables, solicitudes de cambio, riesgos, lecciones y cortes de valor ganado, cada una con los índices de ADR-002.
2. **Given** dos proyectos con tareas, riesgos y demás datos, **When** se piden los datos de uno, **Then** salen solo los suyos.
3. **Given** dos versiones de la misma línea base, **When** se intenta guardar otra con el mismo proyecto, tipo y número de versión, **Then** el sistema la rechaza.
4. **Given** un proyecto, **When** se le añaden el acta, los interesados y el plan, **Then** se guardan dentro del proyecto y se leen con él.

---

### User Story 2 - Cálculos básicos con valores conocidos (Priority: P1)

Los cálculos que la arquitectura asigna a las propias entidades dan siempre el mismo resultado, probado con números conocidos (constitución, principio IV):
- la severidad de un riesgo y su nivel;
- los índices de un corte de valor ganado;
- la versión vigente de una línea base y su total.

**Why this priority**: la 007 y la 010 construyen el valor ganado y los indicadores sobre estos cálculos.

**Independent Test**: con PV 90, EV 80, AC 100 y BAC 200 salen CV −20, SV −10, CPI 0,80, SPI 0,89, EAC 250, ETC 150 y VAC −50. Un riesgo con probabilidad 3 e impacto 5 tiene severidad 15 y es alto.

**Acceptance Scenarios**:

1. **Given** un corte con costo real 0, **When** se calculan los índices, **Then** el CPI, el EAC, el ETC y el VAC quedan sin valor, sin error.
2. **Given** un corte con valor planificado 0, **When** se calcula el SPI, **Then** queda sin valor, sin error.
3. **Given** riesgos con severidad 4, 5, 12 y 15, **When** se pide su nivel, **Then** salen baja, media, media y alta.
4. **Given** las versiones 1 y 2 de la línea base de costo, con la 2 vigente, **When** se pide la vigente, **Then** sale la 2 con la suma de sus partidas.

### Edge Cases

- Un proyecto sin acta, interesados ni plan se lee sin error: esos datos aparecen vacíos.
- Un proyecto sin línea base vigente de un tipo no tiene línea base vigente de ese tipo. No sale otra versión ni da error.
- Una línea base de alcance o de cronograma tiene un total de 0, porque solo la de costo tiene importes.
- Los datos que ya existen (usuarios, proyectos con sus fases, membresías y bitácora) no cambian.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST guardar las entidades de Inicio a Cierre como las reparte ADR-002:
  - **Dentro del proyecto:** el acta de constitución, los interesados, el plan del proyecto con la matriz RACI y el informe final.
  - **En colecciones propias, con el proyecto al que pertenecen:** las líneas base, las tareas, los registros de horas, los incidentes, los entregables con sus evidencias de conformidad, las solicitudes de cambio, los riesgos, las lecciones aprendidas y los cortes de valor ganado.
- **FR-002**: Cada colección propia MUST tener los índices de la tabla de ADR-002, entre ellos el único de proyecto, tipo y versión de las líneas base.
- **FR-003**: Cada entidad MUST tener los campos de su clase en `docs/arquitectura.json`, con los valores posibles cerrados donde la arquitectura los deja abiertos (P-14):
  - la escala de poder e interés;
  - la escala de probabilidad e impacto;
  - los estados de tareas, riesgos, incidentes, entregables y solicitudes de cambio;
  - la prioridad de los incidentes;
  - el enfoque de desarrollo;
  - las responsabilidades de la RACI.
- **FR-004**: Desde un proyecto MUST poder leerse cada una de sus colecciones propias, solo con sus datos.
- **FR-005**: La severidad de un riesgo MUST ser su probabilidad por su impacto, de 1 a 25. El nivel es:
  - **baja**, de 1 a 4;
  - **media**, de 5 a 12;
  - **alta**, de 15 a 25.
- **FR-006**: Un corte de valor ganado MUST guardar el BAC, el PV, el EV y el AC de su fecha y calcular:
  - CV = EV − AC;
  - SV = EV − PV;
  - CPI = EV ÷ AC;
  - SPI = EV ÷ PV;
  - EAC = BAC ÷ CPI;
  - ETC = EAC − AC;
  - VAC = BAC − EAC.

  Un índice que dividiría por cero queda sin valor, y también los que dependen de él.
- **FR-007**: El sistema MUST dar la versión vigente de cada tipo de línea base de un proyecto y la suma de las partidas de una línea base de costo.
- **FR-008**: Cada entidad MUST tener una forma de crear datos válidos de prueba, para que las specs de fase escriban sus pruebas sin preparar los datos a mano.
- **FR-009**: Esta spec MUST NOT añadir pantallas, permisos, reglas de negocio ni registros de bitácora. Son de cada spec de fase.

### Key Entities *(include if feature involves data)*

Detalle de campos y valores en [data-model.md](data-model.md), que es el contrato para las specs de fase.

- **Dentro del proyecto:** ActaConstitucion, Interesado, PlanProyecto con AsignacionRaci, InformeFinal.
- **Colecciones propias:**
  - LineaBase, con ElementoAlcance, Actividad y PartidaPresupuesto en su copia inmutable;
  - Tarea y RegistroHoras;
  - Incidente;
  - Entregable con EvidenciaConformidad;
  - SolicitudCambio;
  - Riesgo;
  - LeccionAprendida;
  - CorteValorGanado.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Las 9 colecciones y sus índices existen tras preparar una base vacía, sin pasos manuales.
- **SC-002**: El 100 % de los cálculos de FR-005 a FR-007 coincide con los casos numéricos conocidos de las pruebas.
- **SC-003**: Las pruebas que ya existían siguen pasando sin cambios.
- **SC-004**: La 004, la 007, la 009 y la 010 pueden empezar sin crear modelos ni colecciones propios de otra fase.

## Assumptions

- **Importes:** en la moneda del proyecto, con 2 decimales.
- **Fechas:** las de las colecciones propias son fechas de la base de datos, en UTC. Las que van dentro del proyecto o de una copia de línea base son texto `AAAA-MM-DD`, como las fechas embebidas de la 003.
- **Adjunto de una evidencia de conformidad:** solo se guarda su referencia. Subir archivos es de la spec que lo use.
- **P-14:** el pendiente de `docs/decisiones-arquitectonicas.md` sobre escalas y estados queda resuelto en el data-model de esta spec. La anotación en `docs/` se hace en el siguiente PR de documentación. La arquitectura no cambia: solo se concretan valores que dejaba abiertos.
