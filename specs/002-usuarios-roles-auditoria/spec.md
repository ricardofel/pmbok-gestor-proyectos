# Especificación: Usuarios, roles, aislamiento y auditoría

**Rama**: `feat/002-usuarios-roles-auditoria`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 1 · **Tamaño**: M · **Responsable**: Erick Rodas · **Issue**: #6

**Depende de**: 001 (base de la aplicación)

**Entrada**: ficha 002 de `plan.md` (sección 7.2): "acceso con roles globales y por proyecto, aislamiento entre proyectos y bitácora. Entra: inicio de sesión, recuperación de contraseña (el correo llega al simulador de 015), gestión de usuarios por el Superadmin, Policies por proyecto y bitácora consultable. No entra: membresías de un proyecto concreto (spec 003)."

**Cubre**: CU-01, CU-02, CU-03, CU-04; `R-002`, `DE-01` a `DE-03`, `P-06`; RQ-01 (aislamiento) y RQ-02 (trazabilidad). Componentes `autenticacion`, `policies`, `form-requests`, `controladores`, `svc-auditoria`, `modelos` y `vistas-blade`. Sin cambios de arquitectura: sigue ADR-002 (colecciones `usuarios`, `membresias` y `auditoria`, con sus índices) y ADR-003 (matriz de permisos).

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Iniciar y cerrar sesión (Prioridad: P1)

Una persona con cuenta entra con su correo y su contraseña, trabaja y sale. Quien no tiene sesión no ve nada más que la pantalla de inicio de sesión, la de recuperación y la página de estado.

**Por qué esta prioridad**: sin identidad no hay roles, ni aislamiento, ni bitácora con autor. Todo lo demás se apoya en esto.

**Prueba independiente**: con un usuario creado desde la consola, iniciar sesión, ver la pantalla de inicio con su nombre, cerrar sesión y comprobar que las páginas internas vuelven a pedir el inicio de sesión.

**Escenarios de aceptación**:

1. **Dado** un usuario activo, **cuando** introduce su correo y su contraseña correctos, **entonces** entra en la aplicación y el inicio de sesión queda en la bitácora.
2. **Dado** un correo inexistente, una contraseña incorrecta o un usuario desactivado, **cuando** intenta entrar, **entonces** ve el mismo mensaje genérico de credenciales no válidas, sin pistas de cuál de las tres cosas falló.
3. **Dado** alguien que falla 5 veces seguidas con el mismo correo, **cuando** lo intenta de nuevo, **entonces** el sistema le pide esperar antes de volver a intentarlo.
4. **Dado** un usuario con sesión, **cuando** cierra sesión, **entonces** vuelve a la pantalla de inicio de sesión, la sesión deja de valer y el cierre queda en la bitácora.
5. **Dado** un visitante sin sesión, **cuando** abre una página interna, **entonces** se le lleva a la pantalla de inicio de sesión.
6. **Dado** un usuario con sesión abierta al que el Superadmin desactiva, **cuando** hace su siguiente petición, **entonces** su sesión termina y vuelve a la pantalla de inicio de sesión.

---

### Historia 2 - Aislamiento entre proyectos (Prioridad: P1)

Cada persona solo ve y hace en un proyecto lo que le permite su papel en ese proyecto: el gerente asignado lo gestiona, un Aprobador aprueba, un Miembro lo consulta, el Superadmin lo ve todo en solo lectura y nadie más entra.

**Por qué esta prioridad**: el aislamiento es obligatorio (`P§2`, `P§8`, RQ-01) y lo usan todas las specs que muestran o cambian datos de un proyecto.

**Prueba independiente**: con dos gerentes, cada uno con un proyecto, comprobar que cada gerente abre el suyo y recibe «prohibido» (403) en el del otro; y comprobar con pruebas de la regla cada combinación de papel y acción de la matriz.

**Escenarios de aceptación**:

1. **Dado** un gerente y un proyecto de otro gerente, **cuando** lo abre, **entonces** recibe 403 y no ve ningún dato del proyecto.
2. **Dado** el gerente asignado a un proyecto, **cuando** lo abre, **entonces** lo ve y puede gestionarlo.
3. **Dado** un usuario con membresía de Aprobador o de Miembro en un proyecto, **cuando** lo abre, **entonces** lo ve; solo el Aprobador puede aprobar, y nunca lo que él mismo propone como gerente.
4. **Dado** el Superadmin, **cuando** abre cualquier proyecto, **entonces** lo ve, pero no puede gestionarlo ni aprobar nada.
5. **Dado** un usuario sin rol ni membresía en un proyecto, **cuando** lo abre, **entonces** recibe 403.

---

### Historia 3 - Gestión de usuarios por el Superadmin (Prioridad: P1)

El Superadmin da de alta a las personas con su rol global, corrige sus datos, cambia su rol y las da de baja o las reactiva. Cada cambio queda en la bitácora con el valor anterior y el nuevo.

**Por qué esta prioridad**: sin altas no hay gerentes ni equipo; es parte de la aceptación de la ficha («alta, baja y cambio de rol quedan en la bitácora con el valor anterior y el nuevo»).

**Prueba independiente**: con sesión de Superadmin, dar de alta un gerente, cambiarle el rol, darlo de baja y reactivarlo; comprobar la lista de usuarios y que la bitácora tiene las cuatro acciones con sus valores.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** da de alta a una persona con nombre, correo y rol global, **entonces** la persona aparece en la lista como activa, recibe por correo un enlace para establecer su contraseña y el alta queda en la bitácora con los valores nuevos.
2. **Dado** un correo que ya tiene cuenta, **cuando** el Superadmin intenta darlo de alta otra vez, **entonces** ve un error en el campo del correo y no se crea nada.
3. **Dado** un usuario, **cuando** el Superadmin le cambia el rol, **entonces** el cambio queda en la bitácora con el rol anterior y el nuevo.
4. **Dado** un usuario activo, **cuando** el Superadmin lo da de baja, **entonces** queda desactivado (no se borra, para conservar su historial), no puede iniciar sesión y la baja queda en la bitácora; al reactivarlo puede volver a entrar.
5. **Dado** el Superadmin, **cuando** intenta quitarse a sí mismo el rol o darse de baja, **entonces** el sistema lo impide, para que nunca se quede el sistema sin Superadmin por error.
6. **Dado** un usuario que no es Superadmin, **cuando** intenta abrir la gestión de usuarios, **entonces** recibe 403.
7. **Dado** un sistema recién instalado, sin usuarios, **cuando** una persona del equipo ejecuta el comando de consola documentado, **entonces** se crea el primer Superadmin con la contraseña que indique y el alta queda en la bitácora como hecha por el sistema.

---

### Historia 4 - Recuperar la contraseña (Prioridad: P2)

Quien olvidó su contraseña pide un enlace con su correo, lo recibe y elige una nueva. El enlace caduca y solo sirve una vez.

**Por qué esta prioridad**: sin ella, cada olvido necesita al Superadmin; el alta de usuarios también usa este enlace para que la persona elija su primera contraseña. Es P2 porque la entrada básica (historia 1) funciona sin ella.

**Prueba independiente**: pedir el enlace para un usuario, abrirlo, poner una contraseña nueva y entrar con ella; repetir con un enlace caducado y comprobar que se rechaza.

**Escenarios de aceptación**:

1. **Dado** un usuario activo, **cuando** pide recuperar la contraseña con su correo, **entonces** recibe un correo con un enlace personal.
2. **Dado** un correo sin cuenta o de un usuario desactivado, **cuando** se pide la recuperación, **entonces** la pantalla responde lo mismo que en el caso anterior (no revela qué correos existen) y no se envía nada.
3. **Dado** un enlace válido, **cuando** el usuario pone una contraseña nueva que cumple las reglas y la confirma, **entonces** la contraseña cambia, puede entrar con ella, el enlace deja de valer y el cambio queda en la bitácora.
4. **Dado** un enlace con más de 60 minutos, **cuando** se usa, **entonces** se rechaza con un mensaje que invita a pedir otro.
5. **Dado** alguien que pide enlaces seguidos para el mismo correo, **cuando** lo hace antes de que pase un minuto, **entonces** el sistema le pide esperar.

---

### Historia 5 - Consultar la bitácora (Prioridad: P2)

El Superadmin consulta quién hizo qué y cuándo, con el valor anterior y el nuevo, y la filtra por persona, acción, tipo de registro y fechas.

**Por qué esta prioridad**: cumple RQ-02 y CU-04. Es P2 porque los registros se guardan desde la historia 1 aunque todavía no se puedan consultar en pantalla.

**Prueba independiente**: con varias acciones registradas, abrir la bitácora como Superadmin, filtrar por una persona y por un rango de fechas, y comprobar que solo salen las que coinciden, de la más reciente a la más antigua.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre la bitácora, **entonces** ve los registros de la más reciente a la más antigua, con fecha y hora, autor (o «Sistema»), acción, registro afectado y los valores anterior y nuevo, por páginas.
2. **Dado** filtros de persona, acción, tipo de registro y rango de fechas, **cuando** los aplica, **entonces** solo ve los registros que cumplen todos a la vez.
3. **Dado** un rango de fechas con la fecha final anterior a la inicial, **cuando** lo aplica, **entonces** ve un error en el filtro.
4. **Dado** un usuario que no es Superadmin, **cuando** abre la bitácora, **entonces** recibe 403.
5. **Dado** cualquier usuario, **cuando** busca cómo cambiar o borrar un registro de la bitácora, **entonces** no hay ninguna forma: la bitácora solo se consulta.

---

### Casos límite

- El correo se escribe con mayúsculas o espacios alrededor: se trata igual que en minúsculas y sin espacios, al dar de alta, al entrar y al recuperar la contraseña.
- Dos altas con el mismo correo al mismo tiempo: la base de datos rechaza la segunda (índice único), aunque la validación no lo haya detectado.
- Un enlace de recuperación se usa dos veces: la segunda se rechaza.
- Se pide un segundo enlace de recuperación: el anterior deja de valer.
- La bitácora nunca guarda contraseñas, ni su resumen, ni los tokens de recuperación.
- Un proyecto que no existe: 404, no 403, y sin datos.
- El identificador de un usuario o de un proyecto en la dirección no tiene el formato válido: 404.
- El formulario se envía sin el token de protección contra falsificación de peticiones, o con la sesión caducada: se rechaza y se pide volver a intentarlo.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Acceso (CU-01)**

- **FR-001**: Las personas DEBEN poder iniciar sesión con su correo y su contraseña, y cerrarla.
- **FR-002**: Todas las páginas DEBEN exigir sesión, salvo el inicio de sesión, la recuperación de contraseña y la página de estado (spec 001).
- **FR-003**: Un correo inexistente, una contraseña incorrecta y un usuario desactivado DEBEN dar el mismo mensaje genérico.
- **FR-004**: Tras 5 intentos fallidos seguidos con el mismo correo desde el mismo origen, el sistema DEBE pedir esperar antes de aceptar otro intento.
- **FR-005**: Al iniciar sesión se DEBE renovar el identificador de la sesión; al cerrarla, invalidarla.
- **FR-006**: Un usuario desactivado con la sesión abierta DEBE perderla en su siguiente petición.

**Recuperación de contraseña (CU-02)**

- **FR-007**: Un usuario activo DEBE poder pedir un enlace de recuperación con su correo; la respuesta en pantalla DEBE ser la misma exista o no la cuenta.
- **FR-008**: El enlace DEBE caducar a los 60 minutos, servir una sola vez y anular los enlaces anteriores del mismo usuario.
- **FR-009**: La contraseña nueva DEBE tener al menos 8 caracteres y confirmarse.
- **FR-010**: Se DEBE limitar la petición de enlaces a una por minuto y correo.
- **FR-011**: El correo DEBE salir por el canal de correo configurado en el entorno: en local, el simulador de correo de la spec 015 cuando exista; mientras tanto, el registro de la aplicación (`P-06`, decisión D3 del plan).

**Gestión de usuarios (CU-03)**

- **FR-012**: El Superadmin DEBE poder listar los usuarios con su nombre, correo, rol global y estado.
- **FR-013**: El Superadmin DEBE poder dar de alta a una persona con nombre, correo y rol global (Superadmin, Gerente de proyecto o ninguno); el sistema le DEBE enviar el enlace para establecer su contraseña.
- **FR-014**: El Superadmin DEBE poder cambiar el nombre, el correo y el rol global de un usuario, darlo de baja (desactivarlo, sin borrarlo) y reactivarlo.
- **FR-015**: El correo DEBE ser único entre todos los usuarios, sin distinguir mayúsculas.
- **FR-016**: El Superadmin NO DEBE poder cambiar su propio rol ni darse de baja.
- **FR-017**: DEBE existir un comando de consola documentado para crear un Superadmin, pensado para el primer arranque.

**Autorización (Policies, ADR-003)**

- **FR-018**: El acceso a cada proyecto DEBE decidirse con esta matriz: el Superadmin lo ve en solo lectura y no aprueba; el gerente asignado lo ve y lo gestiona; un usuario con membresía de Aprobador lo ve y aprueba; uno con membresía de Miembro lo ve; nadie más entra (403).
- **FR-019**: Quien es el gerente asignado de un proyecto NO DEBE poder aprobar en ese proyecto, aunque tenga además una membresía de Aprobador.
- **FR-020**: Un proyecto inexistente DEBE dar 404, no 403.
- **FR-021**: La gestión de usuarios y la bitácora DEBEN estar disponibles solo para el Superadmin (403 para el resto).

**Bitácora (CU-04, RQ-02)**

- **FR-022**: Se DEBEN registrar en la bitácora: alta, edición, cambio de rol, baja y reactivación de usuarios; inicio y cierre de sesión; y restablecimiento de contraseña.
- **FR-023**: Cada registro DEBE guardar quién (o «Sistema»), qué acción, sobre qué registro, cuándo y los valores anterior y nuevo de los campos que cambian.
- **FR-024**: La bitácora NO DEBE guardar contraseñas, sus resúmenes ni tokens.
- **FR-025**: El Superadmin DEBE poder consultar la bitácora de la más reciente a la más antigua, por páginas de 25, y filtrarla por autor, acción, tipo de registro y rango de fechas.
- **FR-026**: La bitácora NO DEBE poder modificarse ni borrarse desde la aplicación.

**General**

- **FR-027**: Todas las pantallas y mensajes DEBEN estar en español.
- **FR-028**: Todos los formularios DEBEN validar en el servidor y mostrar los errores junto a su campo.
- **FR-029**: Esta spec NO DEBE incluir el alta ni la edición de proyectos, ni la asignación de membresías (spec 003), ni el estilo común de las pantallas (spec 017).

### Entidades clave

- **Usuario**: persona con acceso. Nombre, correo (único), contraseña (solo su resumen), rol global opcional (Superadmin o Gerente de proyecto, que en la arquitectura se llama «Administrador») y si está activo.
- **Membresía**: papel de un usuario en un proyecto concreto (Aprobador o Miembro), desde una fecha. En esta spec solo se lee para autorizar; la asignan los gerentes en la spec 003.
- **Proyecto**: en esta spec, solo lo necesario para autorizar: nombre y gerente asignado. La spec 003 lo completa (fases, estado, alta y edición).
- **Registro de auditoría**: una acción hecha por un usuario o por el sistema: acción, tipo y referencia del registro afectado, fecha y hora, valores anterior y nuevo. No se modifica.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Una persona con cuenta entra en la aplicación en menos de 30 segundos desde la pantalla de inicio de sesión.
- **SC-002**: El 100 % de las combinaciones de papel (Superadmin, gerente asignado, gerente ajeno, Aprobador, Miembro, sin relación) y acción (ver, gestionar, aprobar) de la matriz tienen una prueba automática, y todas pasan.
- **SC-003**: El 100 % de las altas, bajas, reactivaciones y cambios de rol hechos en las pruebas aparecen en la bitácora con el valor anterior y el nuevo.
- **SC-004**: Un enlace de recuperación usado después de 60 minutos se rechaza en el 100 % de los casos probados.
- **SC-005**: El Superadmin encuentra en la bitácora las acciones de una persona en un día concreto en menos de 1 minuto, usando los filtros.
- **SC-006**: Ninguna página interna se ve sin sesión, y ningún registro de la bitácora contiene una contraseña o un token (comprobado con pruebas).

## Supuestos

- El rol global «Administrador» de la arquitectura (`R-002`, ADR-003) se muestra en pantalla como «Gerente de proyecto», que es como lo llaman los casos de uso.
- Un usuario puede no tener rol global: entra en los proyectos solo por sus membresías (Aprobador o Miembro, `DE-01` a `DE-03`).
- La baja es una desactivación reversible: borrar usuarios rompería la bitácora y las referencias de otros registros (aprobaciones, tareas).
- En el alta, el Superadmin no elige la contraseña: la persona la establece con el enlace del correo, que caduca a los 60 minutos; si caduca, puede pedir otro desde «¿Olvidaste tu contraseña?».
- Hasta que la spec 015 añada el simulador de correo, los correos se escriben en el registro de la aplicación, donde se puede copiar el enlace.
- Después de entrar, la persona llega a una pantalla de inicio provisional con su nombre y los accesos de su rol; las specs 003 y 005 la sustituyen por el portafolio y el cuadro de mando. La dirección principal pasa a llevar a esa pantalla (o al inicio de sesión), y la página de estado sigue en su dirección.
- El proyecto de esta spec es el mínimo para autorizar y probar el aislamiento: se crea en las pruebas; el alta y la edición desde pantalla, y la asignación de membresías, son de la spec 003.
- Las pantallas usan un estilo mínimo propio; el layout, el tema, la pantalla de inicio de sesión cuidada y las páginas de error son de la spec 017, que las sustituye.
- Los datos de demostración (1 Superadmin, 3 gerentes, 5 proyectos) son de la spec 013.
