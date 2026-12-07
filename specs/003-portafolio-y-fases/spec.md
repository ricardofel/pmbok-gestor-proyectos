# Especificación: Portafolio de proyectos y motor de fases

**Rama**: `feat/003-portafolio-y-fases`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 1 · **Tamaño**: L · **Responsable**: Erick Rodas · **Issue**: #7

**Depende de**: 002 (usuarios, roles, aislamiento y auditoría)

**Entrada**: ficha 003 de `plan.md` (sección 7.2): "El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar."

**Cubre**: CU-05, CU-07, CU-08, CU-09, CU-39, CU-10, CU-11, CU-12; `R-003`, `DE-01`; RQ-03 (integridad del proceso) y RQ-13 (configurabilidad); proceso «Avance de fase»; escenario ESC-03. Componentes `svc-fases`, `svc-auditoria`, `policies`, `controladores`, `form-requests`, `modelos` y `vistas-blade`. Sigue ADR-002 (fases, entregables obligatorios y aprobaciones embebidos en `proyectos`; índices `gerente_id`, `fase_actual` y `estado`), ADR-003 (matriz de permisos) y ADR-004 (el gerente propone y el Aprobador aprueba).

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Registrar proyectos y consultar el portafolio (Prioridad: P1)

El Superadmin registra un proyecto con su nombre y su gerente, lo corrige o le cambia el gerente, y consulta el portafolio filtrando por fase, gerente y estado. Cada persona ve en el portafolio solo los proyectos a los que tiene acceso.

**Por qué esta prioridad**: sin proyectos no hay fases, ni equipo, ni nada de lo que construyen las specs 004 a 009.

**Prueba independiente**: con dos gerentes, registrar un proyecto para cada uno, filtrar el portafolio por gerente y comprobar que cada gerente solo ve el suyo.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** registra un proyecto con nombre y gerente, **entonces** el proyecto empieza en la fase Inicio, en curso, y el alta queda en la bitácora.
2. **Dado** un proyecto, **cuando** el Superadmin le asigna otro gerente, **entonces** el nuevo gerente lo gestiona, el anterior deja de verlo y el cambio queda en la bitácora con el valor anterior y el nuevo.
3. **Dado** el portafolio, **cuando** el Superadmin filtra por fase, gerente o estado, **entonces** ve solo los proyectos que cumplen todos los filtros.
4. **Dado** un gerente, un Aprobador o un Miembro, **cuando** abre el portafolio, **entonces** ve solo los proyectos donde es gerente o tiene membresía.
5. **Dado** quien no es Superadmin, **cuando** intenta registrar o editar un proyecto, **entonces** recibe 403.

---

### Historia 2 - Avanzar de fase con aprobación (Prioridad: P1)

El gerente completa los entregables obligatorios de la fase actual y propone el paso a la siguiente. Un Aprobador del proyecto lo aprueba o lo rechaza con un comentario. Al aprobar el Cierre, el proyecto queda archivado en solo lectura.

**Por qué esta prioridad**: es el mecanismo que reutilizan todas las fases (`R-003`, ADR-004) y el centro del proceso «Avance de fase».

**Prueba independiente**: con un proyecto en Inicio y un Aprobador, marcar los entregables, proponer el avance, aprobarlo y comprobar que el proyecto está en Planificación con la aprobación registrada (fecha, Aprobador y comentario).

**Escenarios de aceptación**:

1. **Dado** un proyecto con entregables obligatorios pendientes, **cuando** el gerente propone el avance, **entonces** se rechaza y se le muestra la lista de lo que falta.
2. **Dado** un proyecto con todos los obligatorios completos y al menos un Aprobador, **cuando** el gerente propone el avance, **entonces** el proyecto queda «Esperando aprobación» y la propuesta queda en la bitácora.
3. **Dado** un proyecto sin ningún Aprobador, **cuando** el gerente intenta proponer, **entonces** se le explica que antes debe asignar un Aprobador.
4. **Dado** una propuesta, **cuando** un Aprobador la aprueba con un comentario, **entonces** la fase queda completada, empieza la siguiente con sus propios entregables obligatorios y se guardan la fecha, el Aprobador y el comentario.
5. **Dado** una propuesta, **cuando** un Aprobador la rechaza con un comentario, **entonces** el proyecto sigue en la misma fase, en curso, y el rechazo queda guardado con su comentario.
6. **Dado** un proyecto en Cierre, **cuando** se aprueba su avance, **entonces** el proyecto queda archivado y ya nadie puede cambiarlo.
7. **Dado** el gerente, el Superadmin o un Miembro, **cuando** intentan aprobar o rechazar, **entonces** reciben 403.

---

### Historia 3 - Equipo del proyecto (Prioridad: P1)

El gerente asigna a personas como Aprobador (el sponsor) o Miembro de su proyecto, les cambia el papel o las quita.

**Por qué esta prioridad**: sin Aprobador no se puede avanzar de fase (ADR-004) y sin miembros no hay equipo para las specs de Ejecución.

**Prueba independiente**: como gerente, añadir un Aprobador y un Miembro, comprobar que los dos ven el proyecto, quitar al Miembro y comprobar que deja de verlo.

**Escenarios de aceptación**:

1. **Dado** el gerente, **cuando** añade a un usuario activo como Aprobador o Miembro, **entonces** ese usuario ve el proyecto y la membresía queda en la bitácora.
2. **Dado** una membresía, **cuando** el gerente cambia el papel o la quita, **entonces** el cambio se aplica a la siguiente petición de esa persona y queda en la bitácora.
3. **Dado** el gerente, **cuando** intenta añadir a un Superadmin, a sí mismo, a un usuario desactivado o a alguien que ya está en el equipo, **entonces** ve un error junto al campo.
4. **Dado** quien no es el gerente asignado, **cuando** intenta cambiar el equipo, **entonces** recibe 403.

---

### Historia 4 - Configurar los entregables obligatorios de cada fase (Prioridad: P2)

El Superadmin define, para cada una de las 5 fases, la lista de entregables obligatorios y los dominios de desempeño del PMBOK 7 a los que pertenece cada uno.

**Por qué esta prioridad**: RQ-13 pide que sean configurables; mientras tanto, el sistema trae una lista por defecto.

**Prueba independiente**: añadir un entregable a Planificación, aprobar el avance de un proyecto desde Inicio y comprobar que el nuevo entregable aparece como pendiente en su Planificación.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** añade o quita un entregable obligatorio de una fase, **entonces** el cambio se aplica a los proyectos que entren en esa fase a partir de ese momento, y queda en la bitácora.
2. **Dado** un proyecto que ya está en una fase, **cuando** cambia la configuración de esa fase, **entonces** su lista de entregables no cambia.
3. **Dado** quien no es Superadmin, **cuando** abre la configuración, **entonces** recibe 403.

---

### Casos límite

- Dos Aprobadores deciden sobre la misma propuesta a la vez: solo cuenta la primera decisión; la segunda ve que la propuesta ya no está pendiente.
- Mientras una propuesta espera, el gerente no puede marcar ni desmarcar entregables, ni volver a proponer.
- Un proyecto archivado no admite cambios de entregables, equipo, nombre ni gerente; se sigue viendo.
- No hay forma de saltar una fase ni de volver a una anterior: el único cambio de fase es la aprobación del avance, que siempre queda registrada (P-15 resuelto como «sin retroceso», igual que el diagrama de estados).
- El gerente asignado no puede ser a la vez miembro de su proyecto; si el Superadmin le asigna como gerente a quien ya es miembro, se le pide quitar antes la membresía.
- Una fase sin entregables obligatorios configurados se puede proponer en cuanto haya un Aprobador.
- Un Aprobador desactivado no cuenta como Aprobador para proponer.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Portafolio (CU-07, CU-08, CU-09)**

- **FR-001**: El Superadmin DEBE poder registrar un proyecto con nombre (obligatorio, hasta 120 caracteres) y gerente (un usuario activo con rol Gerente de proyecto).
- **FR-002**: Un proyecto nuevo DEBE empezar en la fase Inicio, en curso, con los entregables obligatorios que tenga configurados Inicio en ese momento.
- **FR-003**: El Superadmin DEBE poder cambiar el nombre y el gerente de un proyecto no archivado; cada cambio queda en la bitácora con el valor anterior y el nuevo.
- **FR-004**: El portafolio DEBE listar, 25 por página, los proyectos que la persona puede ver (todos para el Superadmin; para los demás, donde es gerente o tiene membresía) con nombre, gerente, fase actual y estado.
- **FR-005**: El portafolio DEBE poder filtrarse por fase, gerente y estado (en curso, esperando aprobación, archivado), combinados.

**Motor de fases (CU-10, CU-11, CU-12)**

- **FR-006**: Cada proyecto DEBE recorrer en orden Inicio, Planificación, Ejecución, Seguimiento y control y Cierre, sin saltos ni retrocesos.
- **FR-007**: La ficha del proyecto DEBE mostrar en todo momento las 5 fases con su situación (completada, actual o por venir), la fase actual, desde cuándo, y qué entregables obligatorios faltan para avanzar.
- **FR-008**: El gerente DEBE poder marcar cada entregable obligatorio de la fase actual como completado o como pendiente, mientras el proyecto esté en curso. Cada cambio queda en la bitácora.
- **FR-009**: El gerente DEBE poder proponer el avance solo si no quedan entregables obligatorios pendientes y el proyecto tiene al menos un Aprobador activo; si no, se le dice qué falta.
- **FR-010**: Un Aprobador del proyecto DEBE poder aprobar o rechazar una propuesta pendiente con un comentario obligatorio (hasta 1000 caracteres). El sistema vuelve a comprobar los entregables al aprobar.
- **FR-011**: Cada decisión DEBE guardarse en la fase con su fecha, el Aprobador, el comentario y si se aprobó, y quedar también en la bitácora.
- **FR-012**: Al aprobar, la fase queda completada y empieza la siguiente con fecha de inicio y sus entregables obligatorios configurados en ese momento; al aprobar el Cierre, el proyecto queda archivado.
- **FR-013**: Un proyecto archivado NO DEBE admitir cambios (solo lectura) para nadie.
- **FR-014**: Si dos decisiones llegan a la vez sobre la misma propuesta, solo DEBE aplicarse la primera.

**Equipo (CU-39)**

- **FR-015**: El gerente asignado DEBE poder añadir a un usuario activo como Aprobador o Miembro, cambiarle el papel y quitarlo.
- **FR-016**: NO DEBE poder añadirse como miembro a un Superadmin, al gerente del proyecto, a un usuario desactivado ni a quien ya está en el equipo.
- **FR-017**: Cada alta, cambio de papel y baja de una membresía DEBE quedar en la bitácora.

**Configuración (CU-05)**

- **FR-018**: El Superadmin DEBE poder añadir y quitar entregables obligatorios de cada fase, con su nombre (obligatorio, hasta 120 caracteres, sin repetir en la misma fase) y al menos un dominio de desempeño del PMBOK 7.
- **FR-019**: Los cambios de configuración DEBEN aplicarse solo a las fases que empiecen después; las fases ya empezadas conservan su lista.
- **FR-020**: El sistema DEBE traer una lista de entregables obligatorios por defecto para cada fase.

**Comunes**

- **FR-021**: La autorización DEBE seguir la matriz de ADR-003: el Superadmin registra y configura pero no gestiona ni aprueba; el gerente gestiona y propone; el Aprobador decide; el Miembro ve.
- **FR-022**: Todas las pantallas y mensajes DEBEN estar en español y validar en el servidor, con los errores junto a su campo.
- **FR-023**: Esta spec NO DEBE incluir los entregables concretos de cada fase (acta, plan, tareas…: specs 004 a 009), el cuadro de mando (005) ni el estilo común (017).

### Entidades clave

- **Proyecto**: nombre, gerente, fase actual, estado (en curso, esperando aprobación o archivado) y sus 5 fases.
- **Fase del proyecto** (embebida): qué fase es, cuándo empezó, si está completada, sus entregables obligatorios, la propuesta pendiente si la hay y las decisiones (aprobaciones y rechazos).
- **Entregable obligatorio** (embebido en la fase): nombre, dominios de desempeño y si está completado.
- **Aprobación de fase** (embebida en la fase): fecha, Aprobador, comentario y si se aprobó.
- **Plantilla de fase**: lista configurable de entregables obligatorios de una fase, que se copia a cada proyecto al empezar esa fase.
- **Membresía**: la de la spec 002, ahora gestionada por el gerente.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El Superadmin registra un proyecto con su gerente en menos de 1 minuto.
- **SC-002**: En el 100 % de los intentos probados con entregables pendientes o sin Aprobador, el avance se rechaza y se muestra qué falta.
- **SC-003**: El 100 % de las aprobaciones y rechazos probados quedan guardados con fecha, Aprobador y comentario, y en la bitácora.
- **SC-004**: Ningún proyecto cambia de fase sin una aprobación registrada (comprobado con pruebas de cada transición, incluida la doble decisión simultánea).
- **SC-005**: Cada persona ve en el portafolio exactamente los proyectos a los que tiene acceso (comprobado con pruebas para cada papel).
- **SC-006**: Una persona que abre la ficha de un proyecto sabe en menos de 10 segundos en qué fase está y qué le falta para avanzar.

## Supuestos

- Hasta que las specs 004 a 009 conecten sus entregables, el gerente marca a mano cada entregable obligatorio. Esas specs podrán marcarlos desde el servicio de fases con la clave del entregable (por ejemplo, la 004 marcará «Acta de constitución» al aprobarse el acta).
- El comentario del gerente al proponer es opcional; el del Aprobador es obligatorio, al aprobar y al rechazar.
- Mientras una propuesta espera no se puede retirar: si el gerente se equivoca, el Aprobador la rechaza.
- Un proyecto no se borra: el ciclo termina archivándolo al aprobar el Cierre. La spec 009 añade las condiciones propias del cierre (entregables aceptados y sin cambios pendientes).
- La pantalla de inicio enlaza al portafolio; el cuadro de mando que la sustituye es de la spec 005.
- Los datos de demostración (proyectos en cada fase) son de la spec 013.
