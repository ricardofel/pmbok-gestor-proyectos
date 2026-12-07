# Especificación: Observabilidad: métricas, Prometheus y Grafana en local y en CI

**Rama**: `feat/011-observabilidad`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 2 · **Tamaño**: L · **Responsable**: Erick Rodas · **Issue**: #15

**Depende de**: 003 (páginas con datos que medir), 015 (recolector y panel en local, fusionada en el PR #33), 016 (cadena de CI y comentario del PR, en el PR #32)

**Entrada**: descripción del usuario: "Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en local y en cada Pull Request. La aplicación expone métricas de latencia, errores, peticiones y memoria, y un panel de monitoreo versionado en el repositorio las muestra. En cada PR se levanta un entorno temporal, se ejecuta una prueba de carga corta y se recogen la latencia p95, la tasa de errores, las peticiones por segundo y el consumo de memoria. El comentario automático del PR se amplía con esas métricas y con una captura del panel de monitoreo."

**Cubre**: CU-35, CU-36; `R-011`, `P§7.4`, `P§7.5`, RQ-08, `DE-05`, `DE-16` (`P-21`), supuesto `S-12`; ADR-009; proceso «Pipeline de Pull Request» (pasos de entorno efímero y carga, métricas, captura del panel y comentario); escenario ESC-08. Componentes `exportador-metricas`, `prometheus-c`, `grafana-c`, `prueba-carga`, `gha`; nodos `prom-local`, `graf-local`, `app-ci`, `prom-ci`, `graf-ci`, `k6-ci` y el renderizador de Grafana efímero. Sin cambios de arquitectura.

## Clarificaciones

### Sesión 2026-12-07

Cada duda se resolvió con `plan.md`, la constitución y `docs/`, y queda registrada como supuesto.

- P: ¿Qué es «memoria»? → R: el consumo de memoria de la aplicación al atender peticiones: la memoria máxima que usan los procesos que las atienden. Medir la memoria del contenedor desde fuera exigiría un servicio más, que `C-7` obliga a justificar y que no aporta nada a la demo.
- P: ¿Unos umbrales de rendimiento bloquean el PR? → R: no. Los umbrales de latencia y de errores siguen abiertos (`P-13`) y `P§7.4` solo pide recoger y mostrar las métricas. La ejecución falla si el entorno no arranca, si la carga no se puede ejecutar o si no se recogen las métricas (aceptación de la ficha de 011 en `plan.md`); las cifras son informativas.
- P: ¿Qué páginas recorre la carga? → R: las del recorrido principal que ya existen en la rama principal (inicio de sesión, portafolio, ficha de proyecto, CMI de proyecto y de portafolio) con una sesión iniciada, más la página de estado. Las specs de fase añaden sus páginas al guion cuando lleguen.
- P: ¿Enlace al panel o captura? → R: captura (`DE-16`). El panel del entorno temporal desaparece con la ejecución; la captura se adjunta a la ejecución y el comentario la enlaza.
- P: ¿Un comentario aparte para las métricas? → R: no. Se amplía el único comentario de la cadena (016, FR-010).
- P: ¿Quién puede leer las métricas? → R: solo las peticiones que llegan desde la red interna del entorno (los contenedores del propio entorno y el equipo local). Desde fuera, la dirección no existe. Las métricas no llevan datos personales ni identificadores de proyectos.
- P: ¿También al integrar en la rama principal? → R: sí, la misma cadena que en los PR (016, Historia 3), sin comentario.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Ver las métricas de la aplicación en el panel local (Prioridad: P1)

Una persona del equipo arranca el entorno local con el comando de siempre, usa la aplicación o lanza una carga corta con un solo comando y abre el panel de monitoreo. El panel ya muestra la latencia p95, la tasa de errores, las peticiones por segundo y la memoria de la aplicación, sin configurar nada a mano.

**Por qué esta prioridad**: es la parte que no cae si falta tiempo (`plan.md` 3.6) y la que se demuestra en vivo. Sin métricas en la aplicación, nada de lo demás tiene datos.

**Prueba independiente**: arrancar el entorno local, lanzar la carga local y abrir el panel: aparecen las 4 métricas con datos.

**Escenarios de aceptación**:

1. **Dado** el entorno local recién arrancado, **cuando** se mira la lista de objetivos del recolector de métricas, **entonces** la aplicación aparece en marcha (hasta esta spec salía caída).
2. **Dado** tráfico hacia la aplicación, **cuando** se abre el panel versionado, **entonces** muestra la latencia p95, la tasa de errores, las peticiones por segundo y la memoria de los últimos minutos.
3. **Dado** que algunas peticiones terminan en error del servidor, **cuando** se mira el panel, **entonces** la tasa de errores lo refleja.
4. **Dado** un entorno recién creado, **cuando** se abre el panel de monitoreo, **entonces** el panel de la aplicación ya está en la carpeta del proyecto, sin pasos manuales.
5. **Dado** el comando de carga local, **cuando** se ejecuta, **entonces** termina en menos de 2 minutos e imprime un resumen.

---

### Historia 2 - Prueba de carga en un entorno temporal en cada PR (Prioridad: P2)

En cada PR, la cadena de calidad levanta un entorno temporal con la aplicación construida desde el código del PR, su base de datos, el recolector y el panel. Lo llena con datos de prueba conocidos, ejecuta una carga corta y recoge las 4 métricas. Si el entorno no arranca o la carga no se puede ejecutar, la ejecución falla.

**Por qué esta prioridad**: lo exige el enunciado (`P§7.4`, CU-35), pero es lo primero que cae de esta spec si falta tiempo (`plan.md` 3.6, punto 4).

**Prueba independiente**: abrir un PR de prueba y ver en la ejecución el entorno temporal, la carga y las métricas recogidas, adjuntas a la ejecución.

**Escenarios de aceptación**:

1. **Dado** un PR hacia la rama principal, **cuando** corre la cadena, **entonces** se levanta el entorno temporal, se ejecuta la carga y se recogen las 4 métricas.
2. **Dado** que la aplicación no arranca en el entorno temporal, **cuando** termina la ejecución, **entonces** su resultado es fallo, con un mensaje que dice qué no arrancó.
3. **Dado** que no se pueden recoger las métricas, **cuando** termina la ejecución, **entonces** su resultado es fallo.
4. **Dado** una ejecución terminada, **cuando** se miran sus adjuntos, **entonces** están las métricas recogidas, el resumen de la carga y la captura del panel.
5. **Dado** una ejecución terminada, con éxito o con fallo, **cuando** se mira la máquina de CI, **entonces** el entorno temporal ya no existe.

---

### Historia 3 - Métricas y captura del panel en el comentario del PR (Prioridad: P2)

El comentario automático del PR (spec 016) se amplía con una sección de rendimiento: latencia p95, tasa de errores, peticiones por segundo y memoria durante la carga, y un enlace a la captura del panel.

**Por qué esta prioridad**: el comentario con las métricas y el panel es obligatorio en el enunciado (`P§7.5`, CU-36), pero depende de la Historia 2.

**Prueba independiente**: en un PR de prueba, leer la sección de rendimiento del comentario y abrir el enlace a la captura.

**Escenarios de aceptación**:

1. **Dado** un PR cuya ejecución termina, **cuando** se mira la conversación del PR, **entonces** el comentario incluye las 4 métricas y el enlace a la captura del panel.
2. **Dado** que la carga o la recogida de métricas fallan, **cuando** se publica el comentario, **entonces** la sección de rendimiento dice qué falló en lugar de mostrar cifras vacías.
3. **Dado** el enlace a la captura, **cuando** se abre, **entonces** se ve el panel con las 4 métricas del periodo de la carga.
4. **Dado** un PR al que se le suben más cambios, **cuando** termina la nueva ejecución, **entonces** sigue habiendo un solo comentario, actualizado.

### Casos límite

- Las peticiones las atienden procesos distintos: las métricas de todos se acumulan juntas, sin perder peticiones.
- La aplicación se reinicia y los contadores vuelven a cero: el panel muestra tasas y percentiles por intervalo, así que lo tolera.
- Rutas con identificadores (un proyecto concreto): se agrupan por el patrón de la ruta, no por la dirección concreta, para no crear una serie por proyecto.
- Peticiones a direcciones que no existen: se agrupan bajo una sola etiqueta.
- La propia petición de métricas del recolector no se cuenta como tráfico.
- Alguien pide las métricas desde fuera de la red interna: la dirección responde como no encontrada.
- Falla el registro de una métrica: la petición del usuario se atiende igual y el fallo queda en el registro de la aplicación.
- El renderizador de la captura tarda o falla: se reintenta con un tiempo límite; si no se consigue, la ejecución falla y el comentario dice que falta la captura.
- Llegan cambios nuevos al PR mientras corre la carga: la ejecución anterior se cancela (016, FR-015) y el entorno temporal se elimina igual.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: La aplicación DEBE registrar, para cada petición que atiende, su duración, su método, el patrón de su ruta y su código de respuesta.
- **FR-002**: La aplicación DEBE registrar el consumo de memoria de los procesos que atienden las peticiones.
- **FR-003**: Las métricas DEBEN acumularse entre todos los procesos que atienden peticiones, sin añadir un servicio nuevo al entorno (`S-12`).
- **FR-004**: La aplicación DEBE exponer las métricas en el formato del recolector, en la dirección que este ya tiene configurada (spec 015) y sin iniciar sesión.
- **FR-005**: Las métricas DEBEN servirse solo a peticiones que llegan desde la red interna del entorno; desde fuera DEBEN responder como no encontradas. Las redes permitidas son configurables.
- **FR-006**: Las métricas NO DEBEN contener datos personales, identificadores de usuarios o de proyectos ni direcciones concretas: las rutas van por patrón y las no encontradas, agrupadas.
- **FR-007**: La petición de métricas NO DEBE contarse en las métricas de tráfico.
- **FR-008**: Un fallo al registrar o exponer métricas NO DEBE impedir que se atienda la petición del usuario; el fallo DEBE quedar en el registro de la aplicación.
- **FR-009**: El repositorio DEBE incluir un panel de monitoreo versionado con latencia p95, tasa de errores (porcentaje de respuestas de error del servidor), peticiones por segundo y memoria, que aparece sin pasos manuales en local y en el entorno temporal.
- **FR-010**: El repositorio DEBE incluir un guion de carga corta (menos de 2 minutos) que recorre con una sesión iniciada las páginas del recorrido principal que existen, ejecutable en local con un solo comando y en la cadena de CI.
- **FR-011**: En cada ejecución de la cadena, en PR y en la rama principal, DEBE levantarse un entorno temporal con la aplicación construida desde el código de la ejecución, su base de datos, el recolector, el panel y el renderizador de capturas, con la misma definición de servicios que el entorno local siempre que sea posible (RQ-10).
- **FR-012**: El entorno temporal DEBE llenarse con datos de prueba conocidos antes de la carga.
- **FR-013**: La cadena DEBE recoger del recolector las 4 métricas del periodo de la carga.
- **FR-014**: La cadena DEBE generar una captura del panel del periodo de la carga y adjuntarla a la ejecución, junto con las métricas recogidas y el resumen de la carga.
- **FR-015**: La ejecución DEBE fallar si el entorno temporal no arranca, si la carga no se ejecuta, si no se recogen las métricas o si no se genera la captura. Cada espera DEBE tener un tiempo límite y un mensaje claro.
- **FR-016**: Las cifras de rendimiento NO DEBEN bloquear la ejecución por sí solas mientras los umbrales sigan abiertos (`P-13`).
- **FR-017**: El comentario del PR (spec 016) DEBE incluir una sección de rendimiento con las 4 métricas y el enlace a la captura; si algo falló, DEBE decir qué. Sigue siendo un único comentario por PR.
- **FR-018**: El entorno temporal DEBE eliminarse al terminar la ejecución, también si falla o se cancela.
- **FR-019**: Las imágenes y herramientas nuevas DEBEN estar fijadas a versiones concretas.
- **FR-020**: La cadena NO DEBE usar secretos propios ni servicios de pago.
- **FR-021**: Los pasos de monitoreo de la cadena DEBEN poder reproducirse en local con los mismos comandos.
- **FR-022**: Esta spec NO DEBE incluir las alertas (spec 019) ni el monitoreo en el entorno objetivo (spec 014).

### Entidades clave

- **Métrica de petición**: lo que se registra por cada petición atendida: duración, método, patrón de ruta y código de respuesta. Se acumula en contadores e histogramas, no en registros individuales.
- **Métrica de memoria**: el consumo de memoria de los procesos que atienden las peticiones.
- **Panel de monitoreo**: la definición versionada de las 4 gráficas, la misma en local y en CI.
- **Guion de carga**: las páginas que se recorren, con cuántos usuarios simultáneos y durante cuánto tiempo.
- **Resultado de la carga**: las 4 métricas del periodo de la carga, el resumen de la herramienta de carga y la captura del panel, adjuntos a la ejecución.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Con el entorno local arrancado y la carga local en marcha, el panel muestra las 4 métricas con datos en menos de 1 minuto, con 0 pasos manuales.
- **SC-002**: Las peticiones contadas por las métricas durante una carga coinciden con las que envía la herramienta de carga, con una diferencia de como mucho el 1 %.
- **SC-003**: El 100 % de las ejecuciones en PR terminan con el comentario que incluye las 4 métricas y el enlace a la captura, o el motivo por el que faltan.
- **SC-004**: El monitoreo añade menos de 5 minutos a la ejecución de la cadena.
- **SC-005**: Pedidas desde fuera de la red interna, las métricas responden como no encontradas el 100 % de las veces, y su contenido no incluye ningún dato personal ni identificador de proyecto.

## Supuestos

- La spec 016 está en el PR #32, pendiente de su primera ejecución en GitHub. Esta rama la incluye; si cambia antes de fusionarse, se alinea.
- La carga es corta: unos pocos usuarios virtuales durante alrededor de un minuto. El plan fija las cifras.
- Los datos de prueba del entorno temporal son un conjunto mínimo propio: un usuario con sesión y algunos proyectos. Cuando los datos de demostración de la spec 013 estén en la rama principal, la carga puede usarlos.
- La red interna son las direcciones privadas y la de bucle local: así llegan el recolector, desde la red de contenedores, y el equipo local, a través del puerto publicado. El entorno objetivo (spec 014) revisará esta regla detrás de su proxy.
- El enlace a la captura apunta al adjunto de la ejecución, como el informe de calidad de la spec 016 (`DE-12`, `S-14`). La imagen no se puede incrustar en el comentario porque los adjuntos de la ejecución no son públicos como imagen.
- Los contadores viven en la memoria compartida de la aplicación y se pierden al reiniciarla. Es aceptable en local y en CI; en el entorno objetivo el recolector conserva el histórico.
- El recolector consulta la aplicación cada 15 segundos en local (spec 015). En el entorno temporal puede consultarla más a menudo para que una carga de un minuto tenga suficientes muestras.
