# Especificación: Base de la aplicación

**Rama**: `feat/001-base-aplicacion`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 1 · **Tamaño**: S · **Responsable**: Erick Rodas · **Issue**: #5

**Depende de**: 000 (fusionada)

**Entrada**: descripción del usuario: "Como equipo de desarrollo necesitamos una base del sistema que se levante en local con un solo comando, junto con su base de datos, y que muestre una página de estado que confirme que la aplicación funciona y está conectada a la base de datos. Las herramientas de formato, análisis estático y pruebas deben poder ejecutarse en local desde el primer día para que todas las especificaciones siguientes las usen."

**Cubre**: `RS-01`, `RS-03`, `RS-05` (aplicación y base de datos), `P§6`, `P-07` (versiones). Componentes `controladores`, `vistas-blade`, `modelos` y `mongodb`; nodos `app-local` y `mongo-local`. Sin cambios de arquitectura.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Levantar el sistema con un solo comando (Prioridad: P1)

Una persona del equipo clona el repositorio y, con un único comando, tiene en marcha la aplicación y su base de datos en su equipo, sin instalar nada más que el motor de contenedores.

**Por qué esta prioridad**: todas las demás specs se construyen y se prueban sobre este entorno. Sin él nadie puede empezar.

**Prueba independiente**: en un equipo con el repositorio recién clonado, ejecutar el comando documentado y comprobar que la aplicación y la base de datos quedan en marcha.

**Escenarios de aceptación**:

1. **Dado** un clon limpio del repositorio y el motor de contenedores instalado, **cuando** se ejecuta el comando de arranque documentado, **entonces** la aplicación y la base de datos quedan en marcha sin pasos manuales adicionales.
2. **Dado** el entorno ya en marcha, **cuando** se vuelve a ejecutar el mismo comando, **entonces** no se duplica nada ni falla: el entorno sigue en marcha.
3. **Dado** el entorno detenido y vuelto a arrancar, **cuando** se consulta la base de datos, **entonces** los datos guardados antes siguen ahí.

---

### Historia 2 - Página de estado (Prioridad: P1)

Cualquier persona del equipo abre la página de estado en el navegador y ve de un vistazo si la aplicación funciona y si está conectada a la base de datos. Si la base de datos no responde, la página lo dice con claridad en lugar de romperse.

**Por qué esta prioridad**: es la prueba visible de que el esqueleto funciona de punta a punta (aplicación, vistas y base de datos), y la primera comprobación cuando algo falla en local o en la demo.

**Prueba independiente**: con el entorno en marcha, abrir la página de estado y ver que la conexión a la base de datos está correcta; detener solo la base de datos y ver que la página informa del fallo.

**Escenarios de aceptación**:

1. **Dado** el entorno en marcha, **cuando** se abre la página de estado, **entonces** responde correctamente e indica que la aplicación funciona y que la conexión a la base de datos es correcta.
2. **Dado** que la base de datos no responde, **cuando** se abre la página de estado, **entonces** indica que la aplicación funciona pero que la base de datos no está disponible, y responde con un código de servicio no disponible para que una comprobación automática lo detecte.
3. **Dado** cualquiera de los dos casos, **cuando** se lee la página, **entonces** no muestra contraseñas, cadenas de conexión ni trazas internas.
4. **Dado** que todavía no existe otra pantalla, **cuando** se abre la dirección principal de la aplicación, **entonces** se llega a la página de estado.

---

### Historia 3 - Herramientas de calidad desde el primer día (Prioridad: P2)

Cada persona del equipo ejecuta en local, con un comando para cada una, la comprobación de formato, el análisis estático y las pruebas automáticas, sin instalar nada en su equipo. Sobre la base recién creada las tres pasan sin errores, así que cualquier fallo posterior lo introduce el cambio de quien lo ejecuta.

**Por qué esta prioridad**: la constitución exige test-first y calidad continua; las specs siguientes y el CI (016) dan por hecho que estas herramientas existen y pasan.

**Prueba independiente**: con el entorno en marcha, ejecutar los tres comandos documentados y verlos terminar sin errores.

**Escenarios de aceptación**:

1. **Dado** el entorno en marcha, **cuando** se ejecuta la comprobación de formato, **entonces** termina sin errores sobre todo el código del repositorio.
2. **Dado** el entorno en marcha, **cuando** se ejecuta el análisis estático, **entonces** termina sin errores.
3. **Dado** el entorno en marcha, **cuando** se ejecutan las pruebas, **entonces** pasan todas, incluidas las de la página de estado en sus dos casos (base de datos disponible y no disponible).
4. **Dado** que se introduce a propósito un error de formato, de tipos o una prueba que falla, **cuando** se ejecuta la herramienta correspondiente, **entonces** termina con error y señala el problema.
5. **Dado** que se ejecutan las pruebas, **cuando** terminan, **entonces** los datos de desarrollo de la base de datos no se han tocado.

### Casos límite

- La aplicación arranca antes de que la base de datos esté lista: la página de estado informa de la base de datos no disponible y pasa a correcta en cuanto la base de datos responde, sin reiniciar nada.
- El puerto de la aplicación ya está ocupado en el equipo: el arranque falla con un mensaje que lo indica, y el README explica cómo cambiar el puerto.
- Sin conexión a internet, después de una primera descarga: el entorno arranca igual.
- El archivo de configuración local no existe en un clon limpio: el README indica cómo crearlo a partir del ejemplo versionado, que no contiene secretos reales.
- Una persona trabaja en Windows y otra en macOS o Linux: los mismos comandos funcionan en los tres.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: DEBE existir un único comando documentado que levante en local la aplicación y su base de datos.
- **FR-002**: El único requisito en el equipo de cada persona DEBE ser el motor de contenedores (y git); el lenguaje, las dependencias y las herramientas de calidad viven dentro del entorno.
- **FR-003**: Los datos de la base de datos de desarrollo DEBEN conservarse entre arranques del entorno.
- **FR-004**: La aplicación DEBE ofrecer una página de estado, accesible sin iniciar sesión, que muestre el nombre de la aplicación, que la aplicación funciona y si la conexión a la base de datos es correcta.
- **FR-005**: La página de estado DEBE comprobar la conexión a la base de datos en cada consulta, sin guardar el resultado de una consulta anterior.
- **FR-006**: Si la base de datos no responde, la página de estado DEBE indicarlo y responder con un código de servicio no disponible; si responde, con un código de éxito.
- **FR-007**: La página de estado NO DEBE mostrar contraseñas, cadenas de conexión, trazas ni otros datos internos.
- **FR-008**: Mientras no exista otra pantalla, la dirección principal de la aplicación DEBE llevar a la página de estado.
- **FR-009**: La página de estado DEBE estar en español.
- **FR-010**: DEBE haber un comando documentado para cada herramienta de calidad: comprobación de formato, análisis estático y pruebas automáticas, ejecutables dentro del entorno.
- **FR-011**: Las tres herramientas DEBEN pasar sin errores sobre el código entregado por esta spec.
- **FR-012**: Las pruebas DEBEN cubrir la página de estado con la base de datos disponible y no disponible.
- **FR-013**: Las pruebas DEBEN usar una base de datos distinta de la de desarrollo.
- **FR-014**: Las versiones de las piezas base (lenguaje, framework, acceso a la base de datos y la propia base de datos) DEBEN quedar fijadas en el repositorio para que todo el equipo y el CI usen las mismas.
- **FR-015**: La configuración con secretos NO DEBE versionarse; DEBE versionarse un ejemplo sin secretos reales a partir del cual se crea la configuración local.
- **FR-016**: El README DEBE explicar cómo arrancar y detener el entorno, abrir la página de estado, ejecutar las tres herramientas de calidad y cambiar el puerto si está ocupado.
- **FR-017**: Esta spec NO DEBE incluir el CI (016), SonarQube, Prometheus, Grafana ni Mailpit (015 y 011), la base visual (017) ni usuarios (002).

### Entidades clave

- **Estado del sistema**: lo que muestra la página de estado en un momento dado: si la aplicación funciona, si la base de datos responde y cuándo se comprobó. No se guarda.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Desde un clon limpio, una persona del equipo tiene el entorno en marcha con 1 solo comando de arranque, en menos de 10 minutos la primera vez (con descargas) y en menos de 1 minuto las siguientes.
- **SC-002**: Con la base de datos disponible, la página de estado responde en menos de 1 segundo; sin ella, informa del fallo en menos de 5 segundos, sin quedarse colgada. En los dos casos informa correctamente del estado de la base de datos en el 100 % de las pruebas.
- **SC-003**: Las 3 herramientas de calidad terminan sin errores sobre la base, y juntas tardan menos de 2 minutos.
- **SC-004**: Una persona del equipo que no escribió esta spec levanta el entorno, abre la página de estado y ejecuta las 3 herramientas siguiendo solo el README, sin ayuda.
- **SC-005**: Tras una primera descarga, el entorno arranca y la página de estado funciona sin conexión a internet.

## Supuestos

- Cada integrante tiene instalado el motor de contenedores y git; no necesita instalar el lenguaje ni el gestor de dependencias.
- La página de estado es pública porque todavía no hay inicio de sesión (002) y no expone datos sensibles. Se mantiene después como comprobación de salud.
- La base de datos de desarrollo arranca vacía: los datos de demostración son de la spec 013.
- La página de estado usa un estilo mínimo propio; el layout y el tema comunes llegan con la spec 017.
- Los demás servicios del entorno (SonarQube, Prometheus, Grafana, Mailpit) los añade la spec 015 al mismo entorno sin cambiar el comando de arranque.
- El servidor web delante de la aplicación y su puerto, abiertos en `P-07`, se deciden en el plan de esta spec; la ruta de métricas sigue abierta para la spec 011.
