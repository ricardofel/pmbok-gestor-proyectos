# Especificación: Infraestructura local con Docker Compose

**Rama**: `feat/015-infraestructura-compose`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 2 · **Tamaño**: M · **Responsable**: Daniel Campoverde · **Issue**: #19

**Depende de**: ninguna (en paralelo desde el inicio); se une con los servicios de la spec 001 (base de la aplicación, aún sin fusionar, de la que parte esta rama).

**Entrada**: descripción del usuario: "Levantar con un solo comando toda la infraestructura de la arquitectura en local: el analizador de calidad, el recolector de métricas, el panel de métricas y el simulador de correo, en el mismo entorno que la aplicación y su base de datos. La configuración del recolector y del panel vive en el repositorio, el panel arranca conectado al recolector sin pasos manuales, el analizador y el panel conservan su estado entre arranques y, tras una primera descarga, todo arranca sin internet."

**Cubre**: `RS-05`, `P§6`, `DE-05`, `S-02`; soporte de CU-34, CU-35 y CU-38. Componentes `sonarqube-c`, `prometheus-c`, `grafana-c` y `mailpit-c`; nodos `docker-local`, `sonar-local`, `prom-local`, `graf-local` y `mail-local`. Decisión D3 de `plan.md` (sección 12.2). Sin cambios de arquitectura.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Toda la infraestructura con un solo comando (Prioridad: P1)

Una persona del equipo, con el repositorio clonado, ejecuta el mismo comando de arranque que ya usa para la aplicación y obtiene, además de la aplicación y su base de datos, el analizador de calidad, el recolector de métricas, el panel de métricas y el simulador de correo, todos en marcha.

**Por qué esta prioridad**: la cadena de calidad (016), las métricas (011) y las alertas (019) se construyen y se prueban sobre estos servicios. Sin ellos no se puede empezar ninguna de esas specs ni enseñar la cadena en la demo.

**Prueba independiente**: en un clon con las imágenes descargadas, ejecutar el comando de arranque y comprobar con el comando de estado que todos los servicios aparecen en marcha y sanos.

**Escenarios de aceptación**:

1. **Dado** el motor de contenedores en marcha y el repositorio clonado, **cuando** se ejecuta el comando de arranque documentado, **entonces** la aplicación, la base de datos, el analizador de calidad, el recolector de métricas, el panel de métricas y el simulador de correo quedan en marcha sin pasos manuales.
2. **Dado** el entorno en marcha, **cuando** se consulta el estado de los servicios, **entonces** todos aparecen en marcha y, cuando terminan de arrancar, sanos.
3. **Dado** que las imágenes ya se descargaron una vez, **cuando** se arranca el entorno sin conexión a internet, **entonces** todo arranca igual.
4. **Dado** el entorno en marcha, **cuando** se vuelve a ejecutar el comando de arranque, **entonces** no se duplica nada ni falla.

---

### Historia 2 - Panel de métricas conectado al recolector desde el primer arranque (Prioridad: P1)

Quien abre el panel de métricas por primera vez lo encuentra ya conectado al recolector de métricas y con una carpeta para los paneles del proyecto, sin configurar nada a mano. El recolector ya tiene declarado el objetivo de la aplicación, aunque se vea caído hasta que la aplicación exponga sus métricas (spec 011).

**Por qué esta prioridad**: la spec 011 solo tiene que añadir el exportador y el panel versionado; si la conexión dependiera de clics, cada persona y el CI tendrían un entorno distinto.

**Prueba independiente**: con el entorno recién creado, consultar la lista de fuentes de datos del panel y ver la del recolector; consultar los objetivos del recolector y ver el de la aplicación.

**Escenarios de aceptación**:

1. **Dado** un entorno recién creado, **cuando** se consultan las fuentes de datos del panel, **entonces** aparece el recolector de métricas como fuente predeterminada y su comprobación de conexión es correcta.
2. **Dado** un entorno recién creado, **cuando** se consultan las carpetas de paneles, **entonces** existe la carpeta de los paneles del proyecto, lista para los paneles versionados.
3. **Dado** el entorno en marcha, **cuando** se consultan los objetivos del recolector, **entonces** aparece el objetivo `app` (caído hasta que exista el exportador de la spec 011) y el propio recolector en marcha.
4. **Dado** que alguien cambia a mano la fuente de datos en el panel, **cuando** se reinicia el entorno, **entonces** vuelve a la configuración del repositorio.

---

### Historia 3 - Analizador de calidad disponible y con estado persistente (Prioridad: P1)

Una persona del equipo abre el analizador de calidad en su navegador, entra y ve su estado. Lo que haga en él (cambiar la contraseña inicial, crear un proyecto o un token) se conserva al detener y volver a arrancar el entorno.

**Por qué esta prioridad**: la spec 016 necesita un analizador igual que el del CI para probar en local el análisis y el Quality Gate (CU-34).

**Prueba independiente**: con el entorno en marcha, consultar el estado del analizador y verlo listo; cambiar algo, detener y arrancar el entorno, y ver que el cambio sigue.

**Escenarios de aceptación**:

1. **Dado** el entorno en marcha, **cuando** termina de arrancar el analizador, **entonces** su página y su estado responden en el puerto documentado e indican que está listo.
2. **Dado** un cambio hecho en el analizador o en el panel, **cuando** se detiene el entorno (sin borrar sus datos) y se vuelve a arrancar, **entonces** el cambio se conserva.
3. **Dado** un equipo con Windows y el motor de contenedores sobre WSL2, **cuando** el analizador arranca, **entonces** no se detiene por los límites de memoria virtual del sistema; si se quiere el modo estricto, el README explica cómo ajustarlos.

---

### Historia 4 - Correo y alertas simulados (Prioridad: P2)

Una persona del equipo abre la bandeja del simulador de correo en el navegador. Los correos que envíe la aplicación (recuperación de contraseña, spec 002) y las alertas (spec 019) llegan ahí, sin servicios externos reales.

**Por qué esta prioridad**: lo necesitan 002 y 019, que vienen después; aquí solo se deja el servicio listo y la aplicación apuntando a él.

**Prueba independiente**: con el entorno en marcha, enviar un correo de prueba al puerto de correo del simulador y verlo en su bandeja.

**Escenarios de aceptación**:

1. **Dado** el entorno en marcha, **cuando** se abre la bandeja del simulador, **entonces** se ve vacía y lista.
2. **Dado** el entorno en marcha, **cuando** algo envía un correo al simulador dentro del entorno, **entonces** aparece en la bandeja.
3. **Dado** la configuración de ejemplo, **cuando** la aplicación envía correo, **entonces** lo envía al simulador.

### Casos límite

- El analizador tarda en arrancar (de uno a tres minutos): el estado lo muestra «arrancando» hasta que está listo y el README lo avisa.
- El motor de contenedores tiene poca memoria: el README indica la memoria mínima recomendada.
- Un puerto del equipo ya está ocupado (por ejemplo, el 3000 o el 9000): el arranque falla con un mensaje que lo indica y el README explica cómo cambiarlo con una variable.
- La aplicación aún no expone métricas: el recolector muestra su objetivo caído, que es lo esperado, sin que eso impida arrancar nada.
- Se borran los volúmenes (`down -v`): el analizador y el panel vuelven a su estado inicial y el panel recupera la configuración del repositorio.
- Sin internet tras la primera descarga: ningún servicio intenta descargar complementos ni actualizaciones al arrancar.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El mismo comando de arranque de la spec 001 DEBE levantar, además de la aplicación y la base de datos, el analizador de calidad, el recolector de métricas, el panel de métricas y el simulador de correo.
- **FR-002**: Cada servicio nuevo DEBE tener una comprobación de salud, de modo que el estado de los servicios distinga «arrancando», «sano» y «no sano».
- **FR-003**: El analizador de calidad DEBE responder en el puerto 9000 y el panel de métricas en el 3000 del equipo (S-02); el recolector en el 9090 y la bandeja del simulador de correo en su puerto web, para poder consultarlos.
- **FR-004**: Los puertos del equipo DEBEN poder cambiarse con variables de entorno, sin editar el archivo del entorno.
- **FR-005**: Los puertos publicados DEBEN quedar accesibles solo desde el propio equipo, como los de la spec 001.
- **FR-006**: La configuración del recolector DEBE estar versionada en el repositorio e incluir el objetivo `app` y el propio recolector.
- **FR-007**: El panel DEBE arrancar con el recolector como fuente de datos predeterminada y con una carpeta de paneles del proyecto, ambas aprovisionadas desde el repositorio, sin pasos manuales.
- **FR-008**: El analizador y el panel DEBEN conservar su estado entre arranques; el recolector DEBE conservar sus series.
- **FR-009**: Todas las imágenes DEBEN tener una versión fija; ninguna puede usar `latest` ni una etiqueta que cambie sola.
- **FR-010**: Tras una primera descarga, el entorno DEBE arrancar sin internet: ningún servicio descarga complementos, comprueba actualizaciones ni envía estadísticas al arrancar.
- **FR-011**: La configuración de ejemplo DEBE apuntar el correo de la aplicación al simulador de correo.
- **FR-012**: Las credenciales iniciales DEBEN ser las de desarrollo documentadas y configurables con variables, sin secretos reales en el repositorio.
- **FR-013**: El README DEBE explicar los servicios, sus direcciones y credenciales iniciales, el tiempo de arranque del analizador, la memoria recomendada, el ajuste de memoria virtual en WSL2 y cómo preparar el arranque sin internet.
- **FR-014**: Esta spec NO DEBE incluir el exportador de métricas ni el panel de la aplicación (011), las reglas de alerta ni el enrutador de alertas (019), el CI (016) ni la base visual (017).

### Entidades clave

- **Servicio de infraestructura**: cada contenedor del entorno, con su imagen y versión fija, su puerto, su comprobación de salud y, si lo necesita, su volumen de datos.
- **Objetivo de recolección**: cada destino del que el recolector toma métricas (la aplicación y él mismo).
- **Fuente de datos y carpeta de paneles**: la configuración que el panel lee del repositorio al arrancar.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Con 1 solo comando de arranque, los 6 servicios aparecen en marcha; todos están sanos en menos de 5 minutos con las imágenes ya descargadas.
- **SC-002**: En un entorno recién creado, el panel tiene 1 fuente de datos (el recolector) y su prueba de conexión es correcta, con 0 pasos manuales.
- **SC-003**: El recolector lista 2 objetivos: el propio recolector en marcha y `app` caído (hasta 011).
- **SC-004**: Un cambio en el analizador y otro en el panel siguen ahí después de detener y volver a arrancar el entorno (2 de 2).
- **SC-005**: El 100 % de las imágenes del entorno tiene versión fija.
- **SC-006**: Un correo de prueba enviado al simulador aparece en su bandeja en menos de 5 segundos.
- **SC-007**: Una persona del equipo que no escribió esta spec arranca la infraestructura y abre los cuatro servicios siguiendo solo el README.

## Supuestos

Decisiones tomadas en la clarificación, sin persona disponible, a partir de `plan.md` y `docs/` (ver la sección Clarificaciones):

- Los puertos son los por defecto de S-02: SonarQube 9000, Grafana 3000, Prometheus 9090 y Mailpit 1025 (SMTP); la bandeja web de Mailpit usa su puerto por defecto, 8025, que `docs/` no fija.
- `docs/arquitectura.json` no fija versiones de imagen: se toma la última versión estable de cada una a la fecha (plan.md, sección 12.1, fija solo PHP, Laravel y MongoDB).
- El objetivo `app` del recolector apunta al servicio `app` del entorno en la ruta de métricas que usa el adaptador previsto en 011; si 011 elige otra ruta, la cambia en el archivo versionado.
- El analizador local es la edición Community, la misma que el efímero del CI (ADR-008), sin base de datos externa (la integrada basta en local).
- Alertmanager queda fuera (019, con su perfil de Compose); el simulador de correo sí entra aquí (D3) porque también lo usa 002.
- Las credenciales iniciales son las de fábrica de cada herramienta (admin/admin), aceptables porque los puertos solo se abren a este equipo.

## Clarificaciones

### Sesión 2026-12-07

Sin persona disponible: cada duda se resuelve con `plan.md` y `docs/` y se registra como supuesto.

- P: ¿Qué versiones de imagen? → R: las últimas estables a la fecha, fijadas (FR-009); el JSON no las fija.
- P: ¿Se publica el puerto de Prometheus si el nodo `prom-local` no lo lleva en el nombre? → R: sí, 9090 (S-02), solo en `127.0.0.1`, para ver los objetivos (criterio de aceptación de la ficha).
- P: ¿Entra Alertmanager? → R: no; es de 019 (ficha 015, «No entra»).
- P: ¿Se cambia ya el correo de la aplicación a Mailpit? → R: sí, en la configuración de ejemplo (enlace app → mailpit «SMTP :1025» del despliegue local); las pruebas siguen con el mailer `array`.
- P: ¿Cómo se resuelve el límite `vm.max_map_count` de SonarQube en WSL2? → R: el entorno local desactiva las comprobaciones de arranque del buscador interno de SonarQube (modo desarrollo, un solo nodo); el README explica cómo subir el límite si se quiere el modo estricto.
