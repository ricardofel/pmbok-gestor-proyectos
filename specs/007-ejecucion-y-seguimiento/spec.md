# Feature Specification: Ejecución y Seguimiento

**Feature Branch**: `feat/007-ejecucion-y-seguimiento`

**Created**: 2026-12-07

**Status**: Draft

**Input**: User description: "Spec del recorte del 2026-12-07 (plan.md, sección 3.7), que une las fichas 007 y 008 en su versión de la demo:
- tareas con responsable, estado y avance en un Kanban con botones;
- horas y costos reales;
- incidentes;
- entregables con la conformidad del cliente;
- valor ganado (PV, EV, AC, CPI, SPI, EAC) con semáforos frente a la línea base;
- solicitudes de cambio con aprobación, que crean una versión nueva de la línea base y quedan en la bitácora;
- seguimiento de riesgos como cambio de estado.

No entra arrastrar tarjetas en el Kanban. Usa el modelo de datos de la spec 020."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Tareas en un Kanban y registro de horas (Priority: P1)

El gerente asignado crea las tareas del proyecto con su responsable y sus fechas. Las ve en un tablero de tres columnas: por hacer, en curso y hecha. Las mueve con botones y actualiza su avance. En cada tarea registra las horas trabajadas y su costo real (CU-19, CU-20). Con el primer registro de horas queda completado el entregable obligatorio «Registro de horas y costos» de la Ejecución.

**Why this priority**: es el paso 5 del guion de la demo y la fuente del valor ganado (EV) y del costo real (AC).

**Independent Test**: en un proyecto en Ejecución:
1. El gerente crea una tarea para un Miembro del equipo y la mueve a «en curso» con un 40 % de avance.
2. Registra 4 horas con un costo de 100.

La tarea aparece en su columna con su avance, el costo real del proyecto es 100 y el entregable obligatorio queda completado.

**Acceptance Scenarios**:

1. **Given** un proyecto en Ejecución, **When** el gerente crea una tarea sin título o con la fecha de fin anterior a la de inicio, **Then** ve el error en el campo y no se guarda nada.
2. **Given** una tarea en curso, **When** el gerente la mueve a «hecha», **Then** su avance pasa a 100 %. Si la vuelve a «por hacer», pasa a 0 %.
3. **Given** una tarea, **When** el gerente registra horas negativas, un costo negativo o una fecha futura, **Then** ve el error y no se guarda nada.
4. **Given** un proyecto en Inicio o en Planificación, **When** el gerente intenta crear una tarea, **Then** el sistema lo impide y dice que es trabajo de la Ejecución y del Seguimiento y control.
5. **Given** un Miembro, un Aprobador u otro gerente, **When** intenta crear, mover o registrar horas, **Then** recibe 403. Los miembros del equipo y el Superadmin ven el tablero en lectura.

---

### User Story 2 - Valor ganado con semáforos (Priority: P1)

El gerente toma un corte de valor ganado con fecha de hoy (CU-24):
- el **BAC** sale de la línea base de costo vigente;
- el **PV**, del cronograma vigente;
- el **EV**, del avance de las tareas;
- el **AC**, de los costos registrados hasta hoy.

El sistema calcula el CPI, el SPI y el EAC y los muestra con un semáforo frente a la línea base. Los cortes anteriores quedan como historial. Con el primer corte queda completado el entregable obligatorio «Corte de valor ganado» del Seguimiento y control.

**Why this priority**: es el paso 6 del guion y uno de los criterios de aceptación de `prompt.md` §8 (cálculo de EVM probado).

**Independent Test**: un proyecto con estos datos:
- presupuesto vigente de 1000;
- dos actividades de 10 días, una terminada y otra sin empezar;
- tareas con un avance medio del 40 %;
- 500 de costo real.

El corte da PV 500, EV 400, AC 500, CPI 0,80 en rojo, SPI 0,80 en rojo y EAC 1250.

**Acceptance Scenarios**:

1. **Given** un proyecto sin línea base de costo o de cronograma aprobada, **When** el gerente toma un corte, **Then** el sistema avisa de que falta la línea base y no guarda nada (ESC-05).
2. **Given** un corte ya tomado hoy, **When** el gerente toma otro, **Then** el de hoy se actualiza: hay como mucho un corte por día.
3. **Given** un CPI de 0,97, uno de 0,92 y uno de 0,85, **When** se muestran, **Then** salen en verde, amarillo y rojo, con el color también en texto.
4. **Given** un corte sin costo real, **When** se muestra, **Then** el CPI y el EAC aparecen «sin datos», no como error.
5. **Given** alguien que no es el gerente asignado, **When** intenta tomar un corte, **Then** recibe 403. Los miembros del equipo y el Superadmin ven los cortes.

---

### User Story 3 - Solicitudes de cambio que versionan la línea base (Priority: P1)

El gerente propone un cambio sobre una línea base vigente (alcance, cronograma o costo), con su descripción, justificación, análisis de impacto y el contenido nuevo completo (CU-25). Un Aprobador del proyecto lo aprueba o lo rechaza con motivo (CU-26). Si lo aprueba, nace una versión nueva de la línea base, que pasa a ser la vigente. La anterior queda en el historial y no cambia. Todo queda en la bitácora. Cuando no queda ninguna solicitud pendiente, el entregable obligatorio «Solicitudes de cambio resueltas» queda completado.

**Why this priority**: es el paso 6 del guion y un criterio de aceptación de `prompt.md` §8 («las solicitudes de cambio aprobadas actualizan la línea base y quedan en la auditoría»).

**Independent Test**: con la línea base de costo en su versión 1, de 1000:
1. El gerente propone subirla a 1200.
2. El Aprobador la aprueba.

La versión 2, de 1200, es la vigente, la 1 sigue en el historial con 1000, y la bitácora tiene la propuesta y la aprobación.

**Acceptance Scenarios**:

1. **Given** un tipo de línea base sin versión vigente, **When** el gerente intenta proponer un cambio sobre ella, **Then** el sistema lo impide y lo explica.
2. **Given** una solicitud propuesta, **When** el Aprobador la rechaza sin motivo, **Then** ve el error. Con motivo, queda rechazada y la línea base no cambia.
3. **Given** una solicitud ya aprobada o rechazada, **When** alguien intenta decidirla otra vez, **Then** el sistema lo impide.
4. **Given** el gerente, aunque tenga una membresía de Aprobador, **When** intenta aprobar su propia solicitud, **Then** recibe 403 (FR-019 de la 003).
5. **Given** un Miembro, **When** intenta proponer o decidir, **Then** recibe 403.

---

### User Story 4 - Entregables con la conformidad del cliente (Priority: P2)

El gerente registra los entregables del proyecto y los presenta al cliente (CU-22). Después registra la conformidad del cliente: aceptado, o rechazado con motivo, con un comentario (CU-23). Un entregable rechazado se puede volver a presentar. Con el primer entregable presentado queda completado el entregable obligatorio «Entregables presentados al cliente» de la Ejecución.

**Why this priority**: es parte del paso 5 del guion y da el dato de «entregables aceptados» al CMI de la 010.

**Independent Test**: el gerente crea un entregable, lo presenta y registra la conformidad. El entregable queda aceptado, con su evidencia (fecha, quién la registró y el comentario).

**Acceptance Scenarios**:

1. **Given** un entregable sin presentar, **When** el gerente intenta registrar la conformidad, **Then** el sistema lo impide: primero hay que presentarlo.
2. **Given** un entregable presentado, **When** el gerente registra un rechazo sin motivo, **Then** ve el error.
3. **Given** un entregable rechazado, **When** el gerente lo vuelve a presentar y el cliente lo acepta, **Then** tiene dos evidencias y queda aceptado.

---

### User Story 5 - Incidentes y seguimiento de riesgos (Priority: P2)

El gerente registra los incidentes con su prioridad y su responsable, y los resuelve con una descripción de la solución (CU-21). En el seguimiento cierra o reabre los riesgos del registro de riesgos. Todo queda en la bitácora.

**Why this priority**: completa la Ejecución y el Seguimiento del enunciado, y da al CMI los datos de incidentes abiertos y riesgos altos abiertos. No sale en el guion de la demo.

**Independent Test**: el gerente registra un incidente de prioridad alta y lo resuelve, y cierra un riesgo abierto. El incidente queda resuelto con su solución y fecha, y el riesgo cerrado.

**Acceptance Scenarios**:

1. **Given** un incidente sin descripción, **When** el gerente lo registra, **Then** ve el error.
2. **Given** un incidente ya resuelto, **When** el gerente intenta resolverlo otra vez, **Then** el sistema lo impide.

### Edge Cases

- **Archivados:** un proyecto archivado es de solo lectura. Nadie puede cambiar nada (403, como en la 003).
- **Proyecto equivocado:** una tarea, un entregable, un incidente, un riesgo o una solicitud de otro proyecto en la dirección da 404.
- **Responsable de una tarea:** tiene que ser del equipo del proyecto (Aprobador o Miembro) o el propio gerente.
- **Entregables obligatorios:** si la fase actual no tiene ese entregable (por ejemplo, porque el Superadmin cambió la plantilla) o el proyecto espera la aprobación de un avance, la acción se guarda igual y el entregable no se marca.
- **Cálculo del PV:**
  - los hitos (actividades de un solo instante) no cuentan;
  - una actividad que ya terminó cuenta entera, y una que no ha empezado, nada;
  - una en marcha cuenta por los días transcurridos.
- **Cálculo del EV:** sin tareas, el EV es 0.
- **Aprobación simultánea:** si dos Aprobadores aprueban la misma solicitud a la vez, solo una aprobación cuenta y nace una sola versión. Lo mismo vale para presentar un entregable, registrar su conformidad o resolver un incidente desde dos pestañas: solo cuenta el primer envío.
- **Una solicitud pendiente por línea base:** mientras una línea base tenga una solicitud sin decidir, no se propone otra sobre ella. Así, aprobar una segunda solicitud nunca borra sin aviso lo que trajo la primera.
- **Versión nueva que no llega a crearse:** si falla al crearse, la solicitud vuelve a «propuesta» y la versión anterior sigue vigente.
- **Avance de una tarea en curso:** va del 0 al 99 %; al 100 % la tarea se mueve a «hecha».

## Requirements *(mandatory)*

### Functional Requirements

**Acceso y fases**

- **FR-001**: Solo el gerente asignado MUST poder hacer los cambios de esta spec: tareas, horas, incidentes, entregables, cortes, propuestas de cambio y estado de los riesgos.
  - Solo un Aprobador del proyecto que no sea el gerente MUST poder aprobar o rechazar solicitudes de cambio.
  - El equipo (Aprobadores y Miembros) y el Superadmin MUST poder ver las pantallas en lectura.
  - El resto MUST recibir 403.
- **FR-002**: Los cambios MUST hacerse solo con el proyecto en Ejecución o en Seguimiento y control, y sin archivar.

**Tareas y horas (CU-19, CU-20)**

- **FR-003**: Una tarea MUST tener:
  - un título;
  - un responsable opcional del equipo o el gerente;
  - fechas de inicio y fin opcionales, con el fin no anterior al inicio.

  Se crea «por hacer» con avance 0.
- **FR-004**: El gerente MUST poder mover una tarea a otra columna y fijar su avance (de 0 a 100):
  - **«hecha»** fija el avance en 100;
  - **«por hacer»** lo fija en 0;
  - **«en curso»** guarda el avance indicado.
- **FR-005**: Un registro de horas MUST tener una fecha no futura, unas horas mayores que 0 y hasta 24, y un costo de 0 o más. Queda a nombre de quien lo registra.

**Valor ganado (CU-24)**

- **FR-006**: Un corte MUST tener la fecha de hoy y calcular:
  - **BAC:** el total de la línea base de costo vigente.
  - **PV:** BAC × el avance planificado del cronograma vigente a hoy. Es la suma de los días transcurridos de cada actividad (sin los hitos) entre la suma de sus duraciones, contando el día de inicio y el de fin.
  - **EV:** BAC × la media del avance de las tareas.
  - **AC:** la suma de los costos registrados hasta hoy.

  Guarda como mucho un corte por día.
- **FR-007**: El sistema MUST mostrar el último corte y el historial con:
  - CV, SV, CPI, SPI, EAC, ETC y VAC (spec 020);
  - el semáforo del CPI y del SPI con estos umbrales por defecto: amarillo por debajo de 0,95 y rojo por debajo de 0,90.

  Los índices sin valor salen como «sin datos».

**Cambios (CU-25, CU-26)**

- **FR-008**: Una solicitud de cambio MUST tener descripción, justificación, análisis de impacto, el tipo de línea base y el contenido nuevo completo. Ese contenido tiene al menos una fila y es válido según el tipo:
  - **Alcance:** nombre, tipo y prioridad de cada elemento.
  - **Cronograma:** nombre, inicio, fin no anterior al inicio y si es hito, de cada actividad.
  - **Costo:** concepto y monto de cada partida, con el monto de 0 o más.

  Solo se propone sobre un tipo con versión vigente.
- **FR-009**: Al aprobarse, el sistema MUST:
  1. crear la versión siguiente con el contenido propuesto, vigente y enlazada a la solicitud;
  2. dejar la anterior como no vigente y sin cambios;
  3. marcar la solicitud como aprobada, con quién y cuándo.

  Una solicitud solo se decide una vez. Rechazarla exige motivo y no cambia la línea base.
- **FR-010**: El sistema MUST mostrar el historial de versiones de cada línea base, con su número, su fecha de aprobación, su total si es de costo y la solicitud que la originó.

**Entregables, incidentes y riesgos (CU-21, CU-22, CU-23)**

- **FR-011**: Un entregable MUST:
  - nacer pendiente con un nombre;
  - poder presentarse si está pendiente o rechazado;
  - aceptar la conformidad solo si está presentado.

  Cada conformidad añade una evidencia (fecha, quién, aceptado o no, comentario y motivo, obligatorio si se rechaza).
- **FR-012**: Un incidente MUST tener descripción y prioridad, y un responsable opcional. Se resuelve una vez, con su resolución y fecha.
- **FR-013**: El gerente MUST poder cerrar un riesgo abierto o reabrir uno cerrado.

**Trazabilidad y fases**

- **FR-014**: Cada cambio MUST quedar en la bitácora: altas, movimientos, horas, presentaciones, conformidades, cortes, propuestas, aprobaciones, rechazos, resoluciones y cambios de estado de riesgos.
- **FR-015**: El sistema MUST marcar estos entregables obligatorios cuando la fase actual los tiene y el proyecto está en curso:
  - «Registro de horas y costos» con el primer registro de horas;
  - «Entregables presentados al cliente» con la primera presentación;
  - «Corte de valor ganado» con el primer corte;
  - «Solicitudes de cambio resueltas» cuando se decide una solicitud y no queda ninguna pendiente.

**Interfaz**

- **FR-016**: Las pantallas MUST:
  - estar en español;
  - usar el mismo layout y los mismos estilos que las pantallas que ya existen;
  - funcionar con teclado;
  - mostrar los errores por campo;
  - pedir confirmación antes de rechazar una solicitud o un entregable.

## Key Entities *(include if feature involves data)*

Las de la spec 020, sin campos nuevos: Tarea, RegistroHoras, Incidente, Entregable (con EvidenciaConformidad), CorteValorGanado, SolicitudCambio, LineaBase y Riesgo. Contrato en `specs/020-modelo-de-datos/data-model.md`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Los cálculos de PV, EV, AC y de los índices coinciden con casos numéricos conocidos en el 100 % de las pruebas (constitución, principio IV).
- **SC-002**: Tras aprobar un cambio, la línea base vigente es la versión nueva y la anterior sigue intacta. Tiene una prueba.
- **SC-003**: Cada regla de FR-001 tiene una prueba de acceso permitido y otra de denegado (403).
- **SC-004**: El recorrido de los pasos 5 y 6 del guion de la demo se completa en menos de 3 minutos.

## Assumptions

- **Fecha de los cortes:** el EV usa el avance actual de las tareas, por eso un corte solo puede ser de hoy.
- **El EV es la media simple del avance de las tareas,** sin ponderar por duración ni por costo. Basta para un proyecto académico.
- **Umbrales del CPI y del SPI:** van en `config/indicadores.php`, junto a los de la 005. La 010 los hará configurables.
- **Línea base y riesgos:** la versión 1 de cada línea base y los riesgos los crea la 004 (Inicio y Planificación). En las pruebas los crean las fábricas de la 020, y en la demo los datos de la 013.
- **Adjuntos:** la conformidad no sube archivos (spec 020, research R6).
- **Transacciones:** al aprobar un cambio, primero se marca la solicitud como aprobada solo si seguía propuesta, y después se crea la versión. Sin transacciones (P-09), un fallo entre los dos pasos deja la solicitud aprobada sin versión, y se ve en el historial.
