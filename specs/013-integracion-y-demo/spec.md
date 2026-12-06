# Especificación: Integración final, datos de demostración y documentación de entrega

**Rama**: `feat/013-integracion-y-demo`

**Creada**: 2026-12-06

**Estado**: Borrador

**Nivel**: 2 · **Tamaño**: M · **Responsable**: Ricardo Espinosa · **Issue**: #17

**Depende de**: 009, 011, 016, 018 (su implementación espera a que estén fusionadas)

**Entrada**: descripción del usuario: "Antes de la entrega final necesitamos datos de demostración realistas con un Superadmin, tres gerentes, aprobadores, miembros y cinco proyectos en distintas fases y estados de salud, usuarios de prueba documentados, una forma de reiniciar los datos de la demo, una prueba que recorra el ciclo de vida completo de un proyecto de principio a fin, una guía breve de uso para cada rol y la documentación de instalación que remita a la arquitectura ya documentada."

**Cubre**: `P§8` (criterio de datos de demostración), `P§9` (entregables 1, 2 y 4), `R-012`. Sin componentes nuevos ni cambios de arquitectura.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Demo lista con datos realistas (Prioridad: P1)

Quien presenta la defensa arranca el sistema y encuentra, sin cargar nada a mano, un portafolio con un Superadmin, tres gerentes, aprobadores, miembros y cinco proyectos: uno en cada fase (Inicio, Planificación, Ejecución, Seguimiento y control, Cierre) y con los tres estados de salud (verde, amarillo y rojo) representados.

**Por qué esta prioridad**: es el criterio de aceptación de `P§8` y la base de todos los pasos del guion de demo (plan, sección 11).

**Prueba independiente**: arrancar el sistema sobre una base vacía, entrar como Superadmin y comprobar en el panel del portafolio las cinco fases y los tres estados de salud.

**Escenarios de aceptación**:

1. **Dado** un entorno recién instalado, **cuando** se arranca el sistema con el comando documentado, **entonces** el portafolio muestra cinco proyectos, uno por fase, y al menos uno en verde, uno en amarillo y uno en rojo.
2. **Dado** el proyecto precargado en Planificación, **cuando** el gerente lo abre, **entonces** tiene EDT, cronograma y riesgos listos para proponer las líneas base (paso 4 del guion).
3. **Dado** el proyecto precargado en Ejecución, **cuando** el gerente lo abre, **entonces** tiene tareas en el Kanban y un entregable pendiente de conformidad (paso 5).
4. **Dado** el proyecto precargado en Seguimiento y control, **cuando** se abre su CMI, **entonces** muestra valor ganado con semáforos y permite proponer una solicitud de cambio (paso 6).
5. **Dado** el proyecto precargado en Cierre, **cuando** el gerente lo cierra, **entonces** cumple todo lo necesario para cerrarse y queda en solo lectura (paso 7).
6. **Dado** el proyecto precargado en Inicio, **cuando** un gerente que no está asignado intenta abrirlo, **entonces** el sistema le niega el acceso.

---

### Historia 2 - Reiniciar la demo en segundos (Prioridad: P1)

Tras un ensayo, o si algo queda a medias durante la defensa, quien presenta ejecuta un único comando y los datos vuelven exactamente al estado inicial de la demo.

**Por qué esta prioridad**: es la red de seguridad del plan B (plan, sección 11.2).

**Prueba independiente**: modificar datos (crear un proyecto, avanzar una fase), ejecutar el reinicio y comprobar que el portafolio vuelve a los cinco proyectos iniciales con sus fases y estados.

**Escenarios de aceptación**:

1. **Dado** un portafolio modificado durante un ensayo, **cuando** se ejecuta el comando de reinicio, **entonces** los datos vuelven al estado inicial y los usuarios de prueba siguen entrando con sus credenciales documentadas.
2. **Dado** el comando de reinicio, **cuando** se ejecuta dos veces seguidas, **entonces** el resultado es el mismo (no duplica usuarios ni proyectos).
3. **Dado** el README, **cuando** se busca el comando de reinicio, **entonces** advierte de forma visible que borra todos los datos y que no debe usarse en producción.

---

### Historia 3 - Recorrido completo verificado automáticamente (Prioridad: P1)

El equipo tiene una prueba automática que lleva un proyecto de Inicio a Cierre con los roles reales y se ejecuta en cada PR, de modo que nadie rompe el ciclo de vida sin enterarse.

**Por qué esta prioridad**: demuestra que todas las specs funcionan juntas, que es el objetivo de esta spec.

**Prueba independiente**: ejecutar solo esa prueba sobre una base vacía y verla pasar.

**Escenarios de aceptación**:

1. **Dado** un proyecto nuevo con gerente y aprobador, **cuando** la prueba recorre las cinco fases (acta, interesados, plan y líneas base, ejecución con conformidad, seguimiento con un cambio aprobado y cierre), **entonces** termina con el proyecto cerrado, en solo lectura y con la auditoría de cada aprobación.
2. **Dado** un intento de avanzar de fase con un entregable obligatorio pendiente, **cuando** la prueba lo propone, **entonces** el sistema lo impide y dice qué falta.
3. **Dado** un PR, **cuando** corre el CI, **entonces** la prueba del recorrido se ejecuta y su resultado cuenta para el check.

---

### Historia 4 - Documentación de entrega y guía por rol (Prioridad: P2)

Un evaluador o un integrante nuevo instala el sistema siguiendo el README, encuentra los usuarios de prueba y lee una guía breve de lo que puede hacer cada rol, con enlaces a la arquitectura de `docs/`.

**Por qué esta prioridad**: cubre los entregables 1, 2 y 4 de `P§9`; es lo primero que cae si falta tiempo (plan, sección 3.5), pero no la parte de los datos.

**Prueba independiente**: una persona del equipo que no hizo la spec sigue el README en una máquina limpia y llega a la demo sin preguntar nada.

**Escenarios de aceptación**:

1. **Dado** el README, **cuando** se siguen sus pasos de instalación, **entonces** el sistema arranca con Docker Compose y las variables de entorno quedan explicadas.
2. **Dado** el README, **cuando** se busca cómo entrar, **entonces** aparece la tabla de usuarios de prueba con su rol y su proyecto.
3. **Dado** la guía de uso, **cuando** se lee la sección de un rol (Superadmin, gerente, Aprobador, Miembro), **entonces** describe sus tareas principales y lo que no puede hacer.
4. **Dado** el README, **cuando** se busca la arquitectura y el modelo de datos, **entonces** remite a `docs/` sin duplicar su contenido.

---

### Historia 5 - Ensayo del guion y del plan B (Prioridad: P2)

Antes de la defensa, el equipo recorre el guion de la sección 11 de principio a fin, comprueba la lista previa del plan B y deja una grabación de respaldo.

**Por qué esta prioridad**: depende de que todo lo anterior funcione; su resultado es la evidencia de que la demo es repetible.

**Prueba independiente**: un ensayo cronometrado con la lista de comprobación del plan B marcada.

**Escenarios de aceptación**:

1. **Dado** los datos reiniciados, **cuando** se sigue el guion de la sección 11, **entonces** los 9 pasos se completan sin errores en unos 7 minutos y medio.
2. **Dado** el equipo sin conexión a internet, **cuando** se arranca la demo, **entonces** todo el recorrido funciona con las imágenes ya descargadas.

### Casos límite

- El comando de reinicio se ejecuta mientras hay sesiones abiertas: las sesiones antiguas no deben dejar al sistema en un estado inconsistente; basta con volver a entrar.
- Una spec de la que depende 013 cambia los datos que necesita un proyecto precargado (por ejemplo, un entregable obligatorio nuevo): la prueba de los datos de demostración debe fallar para que se note.
- El proyecto en Cierre se cierra durante la demo: el reinicio lo devuelve a «listo para cerrar».
- La alerta del paso 9 solo se muestra si la spec 019 está hecha; si no, el guion la omite sin romperse.
- Arranque sin internet: ningún dato de demostración depende de servicios externos.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El sistema DEBE cargar datos de demostración con 1 Superadmin, 3 gerentes de proyecto y, en cada uno de los 5 proyectos, 1 Aprobador y 2 Miembros propios (5 Aprobadores y 10 Miembros en total, cada uno con membresía en un solo proyecto).
- **FR-002**: Los datos de demostración DEBEN incluir 5 proyectos, exactamente uno en cada fase, repartidos entre los 3 gerentes, con al menos un proyecto en cada estado de salud (verde, amarillo, rojo).
- **FR-003**: Cada proyecto precargado DEBE tener lo que su paso del guion necesita (sección 11.1): el de Planificación, EDT, cronograma y riesgos; el de Ejecución, tareas en el Kanban y un entregable pendiente de conformidad; el de Seguimiento y control, datos de valor ganado; el de Cierre, todo lo necesario para cerrarse.
- **FR-004**: Los datos precargados DEBEN ser coherentes con las reglas del sistema: cada proyecto en una fase posterior a Inicio tiene registradas las aprobaciones y los entregables de las fases anteriores, así que la auditoría y el historial son verosímiles.
- **FR-005**: DEBE existir un único comando que devuelva los datos a su estado inicial, sea idempotente y tarde menos de 30 segundos en el entorno local. El comando no se bloquea por entorno; el README advierte que borra todos los datos y que no se usa en producción.
- **FR-006**: Los usuarios de prueba DEBEN estar documentados en el README con su rol, su proyecto y una contraseña de demostración común y ficticia, válida solo para los datos de demostración.
- **FR-007**: DEBE existir una prueba automática del recorrido completo de un proyecto, de Inicio a Cierre, con los roles reales (gerente propone, Aprobador aprueba), que se ejecute en el CI de cada PR.
- **FR-008**: La prueba del recorrido DEBE comprobar también que no se avanza de fase con un entregable obligatorio pendiente.
- **FR-009**: El README DEBE explicar la instalación con Docker Compose, las variables de entorno, el arranque de la demo y el reinicio, y remitir a `docs/` para la arquitectura y el modelo de datos.
- **FR-010**: DEBE existir una guía breve de uso por rol (Superadmin, gerente, Aprobador, Miembro) en el archivo `GUIA-DE-USO.md` de la raíz del repositorio, enlazada desde el README, con una sección por rol.
- **FR-011**: El guion de demo y la lista de comprobación del plan B de la sección 11 DEBEN ensayarse al menos una vez completos, dejando constancia del resultado en el PR y una grabación de respaldo.
- **FR-012**: Esta spec NO DEBE cambiar la arquitectura ni añadir componentes; si al integrar aparece un hueco, se abre un PR de documentación aparte.

### Entidades clave

- **Usuario de prueba**: persona ficticia con nombre, rol global (Superadmin o gerente) y, por proyecto, membresía de Aprobador o Miembro.
- **Proyecto de demostración**: proyecto con fase, estado de salud, gerente asignado, membresías y los artefactos que su fase exige.
- **Conjunto de datos de demostración**: el estado inicial completo al que vuelve el reinicio.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Desde una instalación limpia, la demo está lista para presentarse con un solo comando de arranque, sin pasos manuales de carga de datos.
- **SC-002**: El portafolio inicial muestra 5 proyectos, 1 por fase, y los 3 estados de salud.
- **SC-003**: El reinicio devuelve los datos al estado inicial en menos de 30 segundos, y repetirlo no cambia el resultado.
- **SC-004**: Los 9 pasos del guion se recorren en el ensayo sin errores y en no más de 8 minutos.
- **SC-005**: La prueba del recorrido completo pasa en el CI del PR de esta spec.
- **SC-006**: Una persona del equipo que no escribió el README instala y entra con cada rol siguiendo solo la documentación, sin ayuda.
- **SC-007**: La demo completa funciona sin conexión a internet.

## Aclaraciones

### Sesión 2026-12-06

- P: ¿Cuántos Aprobadores y Miembros se cargan? → R: 1 Aprobador y 2 Miembros por proyecto, cada uno en un solo proyecto (5 y 10 en total).
- P: El repositorio es público: ¿cómo se manejan las contraseñas de prueba? → R: una contraseña de demostración común y ficticia, documentada en el README.
- P: ¿El reinicio se bloquea en producción? → R: no; solo se documenta en el README que borra los datos y no se usa en producción.
- P: ¿Dónde va la guía por rol? → R: en `GUIA-DE-USO.md`, en la raíz, enlazada desde el README.

## Supuestos

- Las fases son las del modelo: Inicio, Planificación, Ejecución, Seguimiento y control, Cierre. Los estados de salud son los del semáforo (verde, amarillo, rojo).
- El proyecto en Cierre se precarga «listo para cerrar», no cerrado, porque el paso 7 del guion lo cierra en vivo.
- Los nombres de personas y proyectos son ficticios y no corresponden a personas reales.
- El correo de los usuarios de prueba usa un dominio reservado para ejemplos, y el correo de la demo llega a Mailpit (DE-15), nunca a un buzón real.
- El ensayo de la sección 11 se hace cuando 009, 011, 016 y 018 están fusionadas; antes solo se pueden preparar los datos y la documentación con lo que ya exista.
- La alerta del paso 9 depende de la spec 019 (Nivel 2) y es opcional en el guion.
