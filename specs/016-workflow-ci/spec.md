# Especificación: Workflow de CI: análisis estático, tests y SonarQube

**Rama**: `feat/016-workflow-ci`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 2 · **Tamaño**: M · **Responsable**: Daniel Campoverde · **Issue**: #20

**Depende de**: 001 (base de la aplicación, aún sin fusionar), 015 (versión de SonarQube del entorno local)

**Entrada**: descripción del usuario: "Como equipo necesitamos que cada Pull Request hacia la rama principal, y cada integración en ella, ejecuten de forma automática el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. En los Pull Request, al terminar, se publica un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate, con el informe completo adjunto a la ejecución."

**Cubre**: CU-33, CU-34, CU-36; `R-001`, `P§7`, `DE-05`, `DE-12` (supuesto `S-14`); ADR-008; proceso «Pipeline de Pull Request» (pasos de análisis estático, tests, Quality Gate y comentario); escenario ESC-08. Componentes `gha`, `analisis-estatico`, `pruebas`, `sonarqube-c`; nodos `runner`, `mongo-ci` y `sonar-ci`. Sin cambios de arquitectura.

## Clarificaciones

### Sesión 2026-12-07

No había nadie del equipo disponible para responder: cada duda se resolvió con `plan.md`, la constitución y `docs/`, y queda registrada como supuesto.

- P: ¿Qué umbral aplica el Quality Gate, si el servidor de calidad efímero no puede comparar con el código anterior? → R: un umbral propio sobre el código completo (ADR-008: «el Quality Gate se aplica al código completo»): cobertura ≥ 80 % (constitución, principio IV), sin defectos de fiabilidad ni de seguridad (calificación A) y mantenibilidad A. El umbral por defecto del servidor solo mira el código nuevo y en un servidor vacío siempre aprobaría.
- P: ¿Se ejecutan todos los pasos aunque falle uno anterior? → R: sí. La cadena mantiene el orden del proceso del JSON, pero los pasos siguientes se ejecutan igualmente para que el comentario y el informe muestren el estado de todos; la ejecución termina en fallo si falla cualquiera. Si no se pueden instalar las dependencias, no se ejecuta nada más.
- P: ¿Qué pasa con el comentario si el Quality Gate falla? → R: se publica igual (ESC-08: «el comentario se publica igual»), con el estado en rojo.
- P: ¿Un comentario nuevo en cada ejecución o uno solo? → R: uno solo por PR, que se actualiza en cada ejecución, para no llenar la conversación del PR.
- P: ¿«Enlace» al Quality Gate? → R: enlace al informe adjunto a la ejecución (`DE-12`, `S-14`), porque el servidor efímero desaparece al terminar.
- P: ¿Qué versión del servidor de calidad? → R: la edición Community con la versión fijada en el repositorio, la misma que use el entorno local de la spec 015.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - La cadena de calidad bloquea un PR que no la cumple (Prioridad: P1)

Una persona del equipo abre un Pull Request hacia la rama principal. Sin hacer nada más, se ejecutan en orden el análisis estático, los tests con cobertura contra una base de datos desechable y el análisis de calidad con su umbral. Si algo falla, el PR muestra la comprobación en rojo y, con la protección de rama activada, no se puede fusionar.

**Por qué esta prioridad**: es la puerta de calidad que exige el enunciado (`P§7`, `R-001`) y la constitución (principio V). Sin ella el resto de la spec no aporta nada.

**Prueba independiente**: abrir un PR de prueba con un test roto y ver la ejecución en rojo; corregirlo y verla en verde.

**Escenarios de aceptación**:

1. **Dado** un PR hacia la rama principal, **cuando** se abre o se le suben cambios, **entonces** la cadena se ejecuta sola y aparece en el listado de ejecuciones del workflow.
2. **Dado** un PR con un test que falla, **cuando** termina la ejecución, **entonces** su resultado es fallo.
3. **Dado** un PR con un error de formato o de análisis estático, **cuando** termina la ejecución, **entonces** su resultado es fallo.
4. **Dado** un PR cuyo código no cumple el umbral de calidad, **cuando** termina la ejecución, **entonces** su resultado es fallo.
5. **Dado** un PR que lo cumple todo, **cuando** termina la ejecución, **entonces** su resultado es éxito.

---

### Historia 2 - Comentario con los resultados en el PR (Prioridad: P1)

Al terminar la ejecución, el PR recibe un comentario automático con el resumen de los tests (cuántos pasan y cuántos fallan), el porcentaje de cobertura, el estado del umbral de calidad y el resultado de cada paso, con un enlace al informe completo adjunto a la ejecución.

**Por qué esta prioridad**: el comentario es obligatorio en el enunciado (`P§7.5`, CU-36) y es lo que revisa quien aprueba el PR.

**Prueba independiente**: en un PR de prueba, leer el comentario y abrir el enlace al informe.

**Escenarios de aceptación**:

1. **Dado** un PR cuya ejecución termina, con éxito o con fallo, **cuando** se mira la conversación del PR, **entonces** hay un comentario con los tests, la cobertura, el estado del umbral de calidad y el enlace al informe.
2. **Dado** un PR al que se le suben más cambios, **cuando** termina la nueva ejecución, **entonces** el comentario existente se actualiza con los nuevos resultados en lugar de añadirse otro.
3. **Dado** el enlace del comentario, **cuando** se abre, **entonces** lleva al informe completo adjunto a esa ejecución.

---

### Historia 3 - La misma cadena al integrar en la rama principal (Prioridad: P2)

Cuando se integra un cambio en la rama principal, se ejecuta la misma cadena para confirmar que la rama sigue sana, sin publicar ningún comentario (no hay PR).

**Por qué esta prioridad**: detecta lo que se rompe al combinar PRs que por separado pasaban.

**Prueba independiente**: tras fusionar un PR, ver una ejecución sobre la rama principal con los mismos pasos y su informe adjunto.

**Escenarios de aceptación**:

1. **Dado** un cambio integrado en la rama principal, **cuando** se registra, **entonces** se ejecuta la misma cadena y queda el informe adjunto.
2. **Dado** esa ejecución, **cuando** termina, **entonces** no se publica ningún comentario.

### Casos límite

- El servidor de calidad tarda en arrancar: la cadena lo espera un tiempo acotado y, si no arranca, falla con un mensaje claro en lugar de quedarse colgada.
- El análisis de calidad no devuelve resultado en un tiempo acotado: la ejecución falla y el comentario lo dice.
- Fallan los tests: igualmente se genera el informe y se publica el comentario con lo que haya.
- No se pueden instalar las dependencias: la ejecución falla y el comentario indica que no se pudo ejecutar la cadena.
- Se suben cambios nuevos mientras otra ejecución del mismo PR sigue en marcha: la anterior se cancela y solo cuenta la última.
- PR que viene de un repositorio bifurcado (fork): la cadena se ejecuta, pero puede no tener permiso para comentar; el resultado sigue viéndose en la comprobación y en el informe.
- PR hacia otra rama que no es la principal: no se ejecuta esta cadena.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: La cadena DEBE ejecutarse automáticamente en cada PR hacia la rama principal (al abrirlo, reabrirlo y al subirle cambios) y en cada integración en la rama principal.
- **FR-002**: La cadena DEBE ejecutar, en este orden, la comprobación de formato, el análisis estático, los tests con cobertura y el análisis de calidad con su umbral, como en el proceso «Pipeline de Pull Request».
- **FR-003**: Los tests DEBEN ejecutarse contra una base de datos desechable creada para la ejecución, de la misma versión mayor que la del entorno local, y desaparecer al terminar.
- **FR-004**: El análisis de calidad DEBE hacerse en un servidor de calidad desechable creado para la ejecución, con la cobertura de los tests como entrada.
- **FR-005**: La cadena DEBE esperar el resultado del umbral de calidad y fallar si no se cumple.
- **FR-006**: El umbral de calidad DEBE aplicarse al código completo y exigir al menos: cobertura ≥ 80 %, ningún defecto que baje la calificación de fiabilidad o de seguridad por debajo de A, y mantenibilidad A.
- **FR-007**: La ejecución DEBE terminar en fallo si falla cualquiera de los pasos de FR-002.
- **FR-008**: Al terminar, con éxito o con fallo, la ejecución DEBE adjuntar un informe con el resultado de los tests, la cobertura, el estado del umbral de calidad con sus condiciones y las incidencias encontradas por el análisis de calidad.
- **FR-009**: En los PR, al terminar, con éxito o con fallo, DEBE publicarse un comentario con: número de tests que pasan y fallan, porcentaje de cobertura, estado del umbral de calidad, resultado de cada paso y enlace al informe adjunto.
- **FR-010**: Cada PR DEBE tener un único comentario de la cadena, que se actualiza en cada ejecución.
- **FR-011**: En las integraciones en la rama principal NO DEBE publicarse comentario.
- **FR-012**: La cadena DEBE usar los permisos mínimos: leer el código y, solo para el comentario, escribir en el PR.
- **FR-013**: Las herramientas externas que usa la cadena DEBEN estar fijadas a versiones concretas, para que dos ejecuciones del mismo código den el mismo resultado.
- **FR-014**: Las esperas (arranque del servidor de calidad, resultado del umbral) DEBEN tener un límite de tiempo y fallar con un mensaje claro si se superan.
- **FR-015**: Una ejecución nueva del mismo PR DEBE cancelar la anterior que siga en marcha.
- **FR-016**: Los pasos DEBEN poder reproducirse en local con los mismos comandos que en la cadena.
- **FR-017**: La cadena NO DEBE usar secretos propios ni servicios de pago: el servidor de calidad efímero usa credenciales de un solo uso creadas durante la ejecución.
- **FR-018**: Esta spec NO DEBE incluir el entorno efímero con métricas y prueba de carga (011), el despliegue (014) ni la activación de la protección de rama (la hace Ricardo, `plan.md` sección 9.3).

### Entidades clave

- **Ejecución de la cadena**: una pasada de la cadena sobre un PR o sobre la rama principal; tiene un resultado (éxito o fallo) y el resultado de cada paso.
- **Informe de calidad**: lo que se adjunta a la ejecución: resumen de tests, cobertura, estado del umbral con sus condiciones e incidencias. No se guarda fuera de la ejecución.
- **Comentario de resultados**: el resumen del informe en el PR, uno por PR.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de los PR hacia la rama principal y de las integraciones en ella tienen una ejecución de la cadena.
- **SC-002**: Un test roto, un error de formato, un error de análisis estático o un umbral de calidad incumplido dejan la ejecución en fallo en el 100 % de los casos.
- **SC-003**: El 100 % de las ejecuciones en PR terminan con el comentario publicado o actualizado, también cuando fallan.
- **SC-004**: Quien revisa un PR ve los tests, la cobertura y el estado del umbral en el comentario sin abrir otra página, y llega al informe completo con 1 clic.
- **SC-005**: Una ejecución sobre el código actual tarda menos de 10 minutos.

## Supuestos

- El repositorio es público y la cadena corre en las máquinas gratuitas del servicio de CI del repositorio (`plan.md` 9.2).
- El servidor de calidad efímero no analiza PRs por separado ni compara con el código anterior (ADR-008): cada ejecución analiza el código completo y el umbral se aplica a todo.
- El «enlace» al estado del umbral es el enlace al informe adjunto (`DE-12`, `S-14`, pendiente de confirmar con el docente).
- La cobertura del umbral se mide sobre el código de la aplicación. La constitución pide ≥ 80 % en Services y Policies; se aplica a toda la aplicación porque es más estricto y hoy se cumple. Si una spec futura no puede cumplirlo en otras capas, el ajuste se hace en el plan de esa spec.
- Todos los pasos se ejecutan aunque falle uno anterior, para que el informe muestre todo (ver Clarificaciones).
- Los PR desde forks pueden no poder comentar por los permisos del servicio de CI; el equipo trabaja en el mismo repositorio.
- La protección de rama que convierte la comprobación en rojo en un bloqueo de la fusión la activa Ricardo cuando el workflow esté en la rama principal (`plan.md` 9.3).
- La versión del servidor de calidad tiene que coincidir con la del entorno local de la spec 015; si 015 fija otra, se alinean.
