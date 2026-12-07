# Guía de uso por rol

Guía breve del gestor de proyectos PMBOK para cada rol. Para instalarlo y cargar los datos de demostración, mira el [README](README.md). Los correos de ejemplo son los de la demo; la contraseña de todos es `demo-pmbok-2026`.

> Esta guía describe lo que ya está fusionado: acceso y roles (spec 002), portafolio, equipo y fases (003) y cuadro de mando básico (005). Las secciones marcadas como **pendiente** se completan cuando entren las specs de cada fase (004 a 009) y el CMI completo (010).

## Cómo están organizados los permisos

- **Superadmin** (la PMO): ve todo, registra proyectos, gestiona usuarios y configura las fases. No gestiona ni aprueba el trabajo de ningún proyecto.
- **Gerente de proyecto**: gestiona solo los proyectos en los que es el gerente asignado.
- **Aprobador** (Sponsor o cliente): decide el paso de fase de los proyectos en los que tiene ese papel.
- **Miembro**: ve los proyectos de los que forma parte.

Una persona solo ve los proyectos en los que participa. Si intenta abrir otro, la aplicación responde «No tienes permiso» (403).

## Superadmin (`superadmin@example.com`)

1. **Usuarios** (menú «Usuarios»): da de alta a cada persona con su nombre, su correo y, si gestiona proyectos, el rol Gerente de proyecto. Cada una recibe un enlace para elegir su contraseña. Desde ahí también se edita, se cambia el rol y se da de baja o se reactiva.
2. **Proyectos** (menú «Proyectos» → «Registrar proyecto»): nombre y gerente. El proyecto empieza en Inicio. Después se pueden cambiar el nombre y el gerente con «Editar nombre y gerente».
3. **Fases** (menú «Fases»): los entregables obligatorios de cada fase, con sus dominios de desempeño. Un cambio solo afecta a las fases que empiecen después.
4. **Cuadro de mando** (menú «Cuadro de mando»): resumen del portafolio con los proyectos por fase, por gerente y por color de salud, y la lista de proyectos con alerta (rojos primero). Cada alerta abre el cuadro de mando del proyecto.
5. **Bitácora** (menú «Bitácora»): quién cambió qué y cuándo, con el valor anterior y el nuevo. Se filtra por autor, acción, tipo de registro y fechas.

## Gerente de proyecto (`gerente1@example.com`)

1. **Mis proyectos** (menú «Proyectos»): el portafolio muestra solo los suyos. Se filtra por fase y estado.
2. **Equipo** (ficha del proyecto → «Equipo»): añade al Aprobador (el Sponsor o el cliente que decide los pasos de fase) y a los Miembros. También les cambia el papel o los quita. Para proponer un avance hace falta al menos un Aprobador.
3. **Entregables de la fase** (ficha → «Entregables obligatorios»): marca cada entregable cuando esté listo. *Pendiente:* con las specs 004 a 009, cada entregable se marcará solo al aprobar su artefacto (por ejemplo, el acta de constitución en Inicio).
4. **Proponer el avance** (ficha → «Proponer el paso a…»): solo se puede con todos los entregables obligatorios completos. Si falta alguno, la aplicación dice cuál. Mientras espera la decisión, el proyecto queda «Esperando aprobación».
5. **Cuadro de mando del proyecto** (ficha → «Cuadro de mando»):
   - fase y días que lleva en ella;
   - entregables completos y pendientes;
   - días esperando aprobación;
   - semáforo de salud con su motivo.

   Umbrales por defecto: amarillo desde 30 días en la fase y rojo desde 60; amarillo desde 3 días esperando aprobación y rojo desde 7.
6. *Pendiente (specs 004 a 009):* acta e interesados, EDT, cronograma, presupuesto y riesgos, Kanban de tareas, valor ganado, solicitudes de cambio y cierre.

## Aprobador (`aprobador3@example.com`)

1. **Proyectos** (menú «Proyectos»): ve los proyectos en los que tiene un papel.
2. **Decidir un avance** (ficha del proyecto, cuando dice «Esperando aprobación»): «Aprobar el avance» o «Rechazar», siempre con un comentario.
   - La aprobación guarda la fecha, quién aprobó y el comentario, y el proyecto pasa a la fase siguiente.
   - Si se aprueba el Cierre, el proyecto queda archivado y en solo lectura.
   - Si se rechaza, sigue en la misma fase.
   - El historial de decisiones de cada fase está en la ficha.
3. *Pendiente (specs 004 a 009):* aprobar el acta, las líneas base, la conformidad de los entregables y las solicitudes de cambio.

## Miembro (`miembro1@example.com`)

1. **Proyectos** (menú «Proyectos»): ve los proyectos de los que forma parte, con su fase, sus entregables y el historial de decisiones. No puede cambiar nada.
2. *Pendiente (spec 007):* el tablero Kanban con sus tareas y el registro de horas.

## Preguntas frecuentes

- **No puedo proponer el avance.** Falta un entregable obligatorio (la aplicación dice cuál) o el proyecto no tiene ningún Aprobador activo.
- **No veo un proyecto.** Solo aparecen aquellos en los que eres gerente o tienes un papel en el equipo. Pide al gerente que te añada.
- **Olvidé la contraseña.** En la pantalla de inicio de sesión, pulsa «¿Olvidaste tu contraseña?». Mientras no exista el simulador de correo (spec 015), el enlace se saca del registro, como explica el README.
