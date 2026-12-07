# Feature Specification: CMI básico de proyecto y de portafolio

**Feature Branch**: `feat/005-cmi-basico`
**Created**: 2026-12-07
**Status**: Draft
**Input**: User description: "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - CMI de proyecto (Priority: P1)

El gerente asignado abre el cuadro de mando de su proyecto y ve de un vistazo en qué fase está, cuántos días lleva en ella, cuántos entregables obligatorios de la fase tiene completos y cuáles le faltan, y un semáforo de salud general. Si el avance espera la decisión del Aprobador, ve también cuántos días lleva esperando. El Superadmin puede abrir el mismo cuadro en lectura (CU-30, DE-08).

**Why this priority**: es el cuadro que usa a diario quien gestiona el proyecto y el que se enseña en el escenario ESC-02.

**Independent Test**: con un proyecto en Planificación desde hace 40 días y 1 de 4 entregables completos, el gerente abre el cuadro y ve «Planificación», «40 días», «1 de 4» con los 3 pendientes y el semáforo amarillo.

**Acceptance Scenarios**:

1. **Given** un proyecto en curso que empezó su fase hace 10 días con 1 de 2 entregables completos, **When** su gerente abre el CMI, **Then** ve la fase, «10 días», «1 de 2 (50 %)», el entregable pendiente por nombre y el semáforo verde.
2. **Given** un proyecto que lleva 45 días en su fase, **When** su gerente abre el CMI, **Then** el semáforo de días en la fase y el de salud son amarillos y se muestran los umbrales usados.
3. **Given** un proyecto que espera la aprobación desde hace 8 días, **When** su gerente abre el CMI, **Then** ve los días de espera en rojo y la salud general en rojo.
4. **Given** un proyecto archivado, **When** su gerente abre el CMI, **Then** ve que está archivado y no se muestra semáforo de salud.
5. **Given** un Aprobador, un Miembro u otro gerente, **When** intenta abrir el CMI del proyecto, **Then** recibe 403 (ESC-02).

---

### User Story 2 - CMI de portafolio (Priority: P1)

El Superadmin abre el cuadro de mando del portafolio y ve el total de proyectos por estado, la distribución por fase y por gerente, cuántos hay en cada color del semáforo y la lista de proyectos con alerta (amarillo o rojo, los rojos primero), con acceso al CMI de cada uno (CU-31, R-005).

**Why this priority**: es la visión consolidada que pide la PMO y abre el guion de la demo.

**Independent Test**: con 3 proyectos (uno verde, uno amarillo, uno rojo) de dos gerentes, el Superadmin ve 3 proyectos, la distribución correcta por fase y por gerente y 2 alertas con el rojo primero; cada alerta enlaza al CMI de su proyecto.

**Acceptance Scenarios**:

1. **Given** proyectos en varias fases y de varios gerentes, **When** el Superadmin abre el CMI del portafolio, **Then** las cifras por fase, por gerente y por estado coinciden con los proyectos registrados.
2. **Given** proyectos con salud amarilla y roja, **When** el Superadmin abre el CMI del portafolio, **Then** aparecen en la lista de alertas, los rojos antes que los amarillos, con el motivo y un enlace al CMI de cada proyecto.
3. **Given** un gerente, un Aprobador o un Miembro, **When** intenta abrir el CMI del portafolio, **Then** recibe 403.

### Edge Cases

- Un proyecto archivado cuenta en los totales y en la distribución por gerente, pero no en la distribución por fase activa ni en las alertas.
- Un proyecto sin entregables obligatorios en su fase muestra «0 de 0» y no se considera en alerta por eso.
- Sin proyectos, el CMI del portafolio muestra un estado vacío y ninguna alerta.
- Si faltara la fecha de inicio de la fase, cuenta 0 días.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST mostrar en el CMI de proyecto la fase actual, el estado, el gerente y los días completos que lleva el proyecto en la fase actual.
- **FR-002**: El sistema MUST mostrar los entregables obligatorios de la fase actual: cuántos están completos sobre el total, su porcentaje y el nombre de cada pendiente y de cada completo.
- **FR-003**: Si el avance espera la decisión del Aprobador, el sistema MUST mostrar los días completos de espera desde la propuesta.
- **FR-004**: Cada indicador con semáforo MUST mostrar su color (verde, amarillo o rojo) junto con su texto, sin depender solo del color, y los umbrales usados.
- **FR-005**: El semáforo MUST usar los umbrales por defecto: días en la fase amarillo desde 30 y rojo desde 60; días esperando aprobación amarillo desde 3 y rojo desde 7. Los umbrales viven en un solo sitio para que la spec 010 los haga configurables (CU-06).
- **FR-006**: La salud general de un proyecto en curso o esperando aprobación MUST ser el peor de los semáforos de sus indicadores. Un proyecto archivado no tiene salud.
- **FR-007**: El CMI de proyecto MUST ser visible solo para el gerente asignado y para el Superadmin (en lectura). Cualquier otra persona recibe 403.
- **FR-008**: El CMI de portafolio MUST mostrar el total de proyectos y cuántos hay en curso, esperando aprobación y archivados.
- **FR-009**: El CMI de portafolio MUST mostrar cuántos proyectos no archivados hay en cada una de las 5 fases y cuántos proyectos tiene cada gerente (con cuántos de ellos en alerta).
- **FR-010**: El CMI de portafolio MUST mostrar cuántos proyectos hay en cada color de salud y la lista de proyectos en alerta (salud amarilla o roja), los rojos primero, con el motivo y un enlace a su CMI.
- **FR-011**: El CMI de portafolio MUST ser visible solo para el Superadmin. Cualquier otra persona recibe 403.
- **FR-012**: Las cifras MUST calcularse en el momento a partir de los proyectos registrados, sin copias que puedan quedar desfasadas.
- **FR-013**: La ficha del proyecto MUST enlazar a su CMI para quien pueda verlo, y el menú MUST enlazar al CMI de portafolio solo para el Superadmin.
- **FR-014**: Las distribuciones MUST verse como barras con su cifra en texto y funcionar sin conexión a internet.

### Key Entities

- **Indicador calculado**: nombre, valor, unidad, umbrales amarillo y rojo, y semáforo resultante. No se guarda: se calcula al abrir el cuadro.
- **Semáforo**: verde, amarillo o rojo, ordenados por gravedad.
- **Proyecto** (spec 003): fuente de la fase, el estado, las fechas y los entregables.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Cada rol ve solo los cuadros que le corresponden: el 100 % de los accesos no permitidos de las pruebas devuelven 403.
- **SC-002**: Las cifras del CMI coinciden con los registros en el 100 % de los casos de prueba (fase, días, entregables, distribuciones y alertas).
- **SC-003**: El semáforo cambia de color exactamente en los umbrales por defecto (29 → verde, 30 → amarillo, 60 → rojo).
- **SC-004**: El gerente responde «¿en qué fase está, cuánto lleva y qué le falta?» en menos de 10 segundos desde que abre el cuadro.

## Assumptions

- Los días se cuentan en días naturales completos desde la fecha guardada (UTC).
- Los umbrales por defecto los fija esta spec; la spec 010 añadirá la configuración por el Superadmin, las 4 perspectivas, las tendencias y la exportación.
- Las gráficas con Chart.js (`graficas-cmi`) necesitan el empaquetado de recursos que trae la spec 017; mientras tanto, las barras se dibujan con HTML y CSS en el servidor, con la cifra siempre en texto.
- Los indicadores de valor ganado (spec 008) se añadirán al cuadro cuando existan.
