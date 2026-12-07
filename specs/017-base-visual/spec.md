# Especificación: Base visual: layout, navegación, tema y componentes

**Rama**: `feat/017-base-visual`

**Creada**: 2026-12-07

**Estado**: Borrador

**Nivel**: 1 · **Tamaño**: M · **Responsable**: Daniel Campoverde · **Issue**: #21

**Depende de**: 001 (base de la aplicación, aún sin fusionar: la rama parte de `feat/001-base-aplicacion`)

**Entrada**: descripción del usuario: "Como equipo necesitamos una base visual común para toda la aplicación: una estructura de página con cabecera y navegación según el rol, un tema de colores y tipografía único, y componentes reutilizables (botones, campos de formulario con sus errores, tablas, tarjetas, indicadores de estado tipo semáforo, mensajes de éxito y error, estados vacíos y diálogos de confirmación), además de la pantalla de inicio de sesión y las páginas de error. Todo en español y funcionando sin conexión a internet."

**Cubre**: CU-01 (solo la pantalla), `P§5`, `RS-02`, ADR-007. Componente `vistas-blade`. Sin cambios de arquitectura.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Estructura común de página (Prioridad: P1)

Cualquier persona que use la aplicación ve en todas las pantallas la misma estructura: una cabecera con el nombre de la aplicación, la navegación que corresponde a su rol, las migas que dicen dónde está y una zona donde aparecen los mensajes de éxito o de error de su última acción.

**Por qué esta prioridad**: es lo que hace que la aplicación parezca un solo producto y lo que reutilizan todas las pantallas de las specs 002 a 009 y 018.

**Prueba independiente**: renderizar una página con el layout como Superadmin, como gerente y sin sesión, y comprobar la cabecera, las opciones de navegación de cada caso, las migas y un mensaje de éxito.

**Escenarios de aceptación**:

1. **Dado** un usuario con sesión, **cuando** abre cualquier pantalla con el layout, **entonces** ve la cabecera con el nombre de la aplicación, su nombre, la opción de cerrar sesión y solo las opciones de navegación de su rol.
2. **Dado** el Superadmin, **cuando** ve la navegación, **entonces** aparecen además las opciones de administración (usuarios y bitácora); un gerente, un Aprobador o un Miembro no las ven.
3. **Dado** una pantalla con migas, **cuando** se muestra, **entonces** las migas enlazan a los niveles anteriores y el último nivel se marca como la página actual.
4. **Dado** que la acción anterior dejó un mensaje de éxito o de error, **cuando** se muestra la siguiente pantalla, **entonces** el mensaje aparece en la zona de mensajes y se anuncia a los lectores de pantalla.
5. **Dado** una persona que usa solo el teclado, **cuando** entra en una pantalla, **entonces** puede saltar directamente al contenido y ve siempre dónde está el foco.

---

### Historia 2 - Componentes reutilizables y página de muestra (Prioridad: P1)

Quien desarrolla una pantalla compone la interfaz con componentes ya hechos (botón, campo con su error, tabla, tarjeta, insignia de estado, semáforo, mensaje, estado vacío y diálogo de confirmación) en lugar de inventar estilos. Una página de muestra, solo disponible en el entorno local, enseña todos los componentes con datos de ejemplo.

**Por qué esta prioridad**: sin componentes comunes cada spec inventaría su estilo y la demo se vería incoherente.

**Prueba independiente**: abrir la página de muestra en local y ver cada componente; comprobar que fuera del entorno local no existe.

**Escenarios de aceptación**:

1. **Dado** el entorno local, **cuando** se abre la página de muestra, **entonces** se ven todos los componentes de la base visual con datos de ejemplo.
2. **Dado** un entorno distinto del local, **cuando** se pide la página de muestra, **entonces** responde «no encontrado».
3. **Dado** un formulario con un error de validación, **cuando** se muestra, **entonces** el error aparece en español junto a su campo, el campo queda marcado como inválido y el error se asocia al campo para los lectores de pantalla.
4. **Dado** una acción destructiva, **cuando** el usuario la pulsa, **entonces** se abre un diálogo de confirmación con el foco en la opción segura (Cancelar); con Escape o Cancelar se cierra sin hacer nada y con Confirmar se envía la acción.
5. **Dado** un indicador de semáforo, **cuando** se muestra, **entonces** su estado se entiende también por el texto, no solo por el color.
6. **Dado** una lista sin elementos, **cuando** se muestra el estado vacío, **entonces** explica que no hay datos y ofrece la siguiente acción posible.

---

### Historia 3 - Inicio de sesión y páginas de error con el tema (Prioridad: P1)

La persona que entra en la aplicación ve una pantalla de inicio de sesión con el aspecto del resto de la aplicación. Si pide algo prohibido, algo que no existe o la aplicación falla, ve una página de error en español, con el mismo tema, que explica qué pasó y le ofrece volver.

**Por qué esta prioridad**: el inicio de sesión es la primera pantalla de la demo (guion, paso 1) y un 403 se enseña cuando se demuestra el aislamiento entre proyectos.

**Prueba independiente**: abrir la pantalla de inicio de sesión, una dirección inexistente, una acción prohibida y un fallo forzado, y comprobar que las cuatro usan el layout y el tema.

**Escenarios de aceptación**:

1. **Dado** una persona sin sesión, **cuando** abre la pantalla de inicio de sesión, **entonces** ve el layout con un formulario de correo y contraseña, con sus etiquetas, y el botón para entrar.
2. **Dado** que el inicio de sesión falla, **cuando** vuelve la pantalla, **entonces** el error aparece junto al campo y el correo escrito se conserva.
3. **Dado** una acción prohibida, **cuando** se pide, **entonces** se muestra la página 403 con el layout, un mensaje en español y un enlace para volver.
4. **Dado** una dirección inexistente, **cuando** se pide, **entonces** se muestra la página 404 con el layout.
5. **Dado** un fallo interno en un entorno sin depuración, **cuando** ocurre, **entonces** se muestra la página 500 con el layout, sin trazas ni datos internos.

---

### Historia 4 - Tema único y sin internet (Prioridad: P2)

El equipo define colores, tipografía y espaciado en un único sitio. Las vistas solo usan los colores del tema, y la interfaz (estilos, scripts y fuentes) se sirve desde la propia aplicación, de modo que funciona en la demo sin conexión.

**Por qué esta prioridad**: garantiza la coherencia a largo plazo y el plan B de la demo (sección 11.2 de `plan.md`).

**Prueba independiente**: ejecutar la comprobación automática de colores y de recursos externos, y compilar los recursos con la red desconectada después de instalarlos.

**Escenarios de aceptación**:

1. **Dado** cualquier vista, **cuando** se ejecuta la comprobación de colores, **entonces** no hay colores escritos a mano fuera del tema (ni valores arbitrarios del tipo `[#...]`).
2. **Dado** el layout renderizado, **cuando** se revisan sus recursos, **entonces** ninguno apunta a un servidor externo (CDN o servicio de fuentes).
3. **Dado** los recursos compilados, **cuando** se revisan, **entonces** incluyen los archivos de las fuentes.

### Casos límite

- Los recursos aún no se han compilado (clon recién hecho sin `npm run build`): las páginas, incluidas las de error, se muestran sin estilos en lugar de fallar con un error 500.
- La página de error se produce antes de abrir la sesión (por ejemplo, un 404 de una ruta inexistente): se muestra igual, sin navegación de usuario.
- El usuario no tiene rol global ni pertenece a ningún proyecto: ve solo las opciones comunes.
- Una opción de navegación apunta a una pantalla que todavía no existe (su spec no se ha fusionado): no se muestra.
- La página de estado (001) no abre sesión ni fija cookies: al pasar a usar el layout lo sigue cumpliendo.
- El navegador no admite los comandos declarativos de diálogo: el diálogo de confirmación sigue funcionando.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: DEBE existir un layout común con cabecera (nombre de la aplicación y, con sesión, nombre del usuario y cerrar sesión), navegación, migas opcionales, zona de mensajes y contenido principal.
- **FR-002**: La navegación DEBE mostrar solo las opciones permitidas al rol del usuario: las comunes para todos y las de administración solo para el Superadmin. Una opción cuya pantalla aún no existe NO DEBE mostrarse. La opción de la sección actual DEBE marcarse como actual.
- **FR-003**: Las migas DEBEN enlazar a los niveles anteriores y marcar el último como página actual.
- **FR-004**: La zona de mensajes DEBE mostrar los mensajes de éxito, error, aviso e información que deja la acción anterior, y un aviso general cuando el formulario enviado tiene errores. Los de éxito e información se anuncian de forma educada y los de error de forma inmediata.
- **FR-005**: El layout DEBE ofrecer un enlace para saltar al contenido, un foco siempre visible y `lang="es"`.
- **FR-006**: El tema (colores, tipografía y espaciado) DEBE definirse en un solo archivo. Solo existen los colores del tema: la paleta por defecto del framework de estilos se desactiva.
- **FR-007**: DEBEN existir los componentes reutilizables: botón (primario, secundario, peligro y enlace; como botón o enlace), campo con error (texto, correo, contraseña, número, fecha, área de texto y selector), tabla, tarjeta, insignia de estado, semáforo (verde, amarillo y rojo con texto), mensaje (éxito, error, aviso e información), estado vacío con acción y diálogo de confirmación.
- **FR-008**: El campo DEBE mostrar su etiqueta, la marca de obligatorio, la ayuda y el error de validación en español junto al campo, marcarlo como inválido, asociar ayuda y error al campo y conservar el valor enviado.
- **FR-009**: El diálogo de confirmación DEBE ser modal, con título, explicación, foco inicial en Cancelar, cierre con Escape y con Cancelar sin efectos, y envío de la acción con el método indicado (incluida la protección CSRF) al confirmar. DEBE funcionar también en navegadores sin comandos declarativos.
- **FR-010**: DEBE existir la pantalla de inicio de sesión con correo, contraseña, «Recordarme» y el botón Entrar, que envía a la ruta de inicio de sesión prevista para la spec 002, y el enlace de recuperación de contraseña cuando esa ruta exista.
- **FR-011**: DEBEN existir las páginas de error 403, 404 y 500 con el layout, un título y una explicación en español y un enlace para volver al inicio. La 500 NO DEBE mostrar trazas ni datos internos.
- **FR-012**: DEBE existir una página de muestra con todos los componentes y datos de ejemplo, disponible solo en el entorno local; en cualquier otro entorno DEBE responder 404.
- **FR-013**: Las vistas NO DEBEN usar colores fuera del tema; una prueba automática DEBE comprobarlo sobre todas las vistas y hojas de estilo.
- **FR-014**: CSS, JavaScript y fuentes DEBEN servirse desde la propia aplicación (fuentes empaquetadas con npm), sin CDN ni servicios externos; una prueba automática DEBE comprobarlo.
- **FR-015**: Si los recursos compilados no existen, las páginas NO DEBEN fallar: se muestran sin estilos.
- **FR-016**: La página de estado (001) DEBE pasar a usar el layout y el tema sin perder su comportamiento (sin sesión ni cookies, 200 o 503, sin datos internos).
- **FR-017**: Esta spec NO DEBE incluir la autenticación real (002), las pantallas de cada fase (002 a 009 y 018), modo oscuro, animaciones, responsividad fina para móvil ni la auditoría WCAG completa (012).

### Entidades clave

- **Opción de navegación**: texto, ruta de destino y roles que la ven. No se guarda: se define en el código.
- **Mensaje flash**: tipo (éxito, error, aviso, información) y texto; vive en la sesión durante una petición.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: La página de muestra enseña los 9 tipos de componente de FR-007 con datos de ejemplo.
- **SC-002**: Inicio de sesión, 403, 404 y 500 usan el layout y el tema (4 de 4, comprobado por pruebas automáticas).
- **SC-003**: 0 colores fuera del tema en las vistas y hojas de estilo, comprobado por una prueba automática.
- **SC-004**: 0 peticiones a servidores externos al cargar cualquier pantalla: la interfaz se ve igual sin conexión.
- **SC-005**: Una pantalla nueva de las specs siguientes se compone solo con el layout y los componentes, sin clases de color propias, siguiendo la guía de componentes en menos de 15 minutos.
- **SC-006**: La compilación de recursos y las pruebas, el formato y el análisis estático pasan sin errores.

## Supuestos

Decisiones tomadas sin humano disponible (fase de aclaración), a partir de `plan.md` y `docs/`:

- **Inicio de sesión (002 sin hacer)**: esta spec entrega solo la vista y la ruta `GET /login` (nombre `login`, que Laravel usa para redirigir a quien no tiene sesión). El formulario envía `POST /login` con los campos `email`, `password` y `remember` (convenciones de Laravel); la spec 002 crea esa ruta, el controlador, la validación y la auditoría (ESC-01). El botón de cerrar sesión envía `POST /logout`, también de la 002.
- **Rol del usuario**: la navegación lee el atributo `rol` del usuario (valores del enum `Rol` de `docs/arquitectura.json`: `SUPERADMIN`, `ADMINISTRADOR`); acepta texto o enum. Si la 002 lo guarda de otra forma, solo cambia un método.
- **Opciones de navegación**: Portafolio (`proyectos.index`, spec 003) para todos; Usuarios (`usuarios.index`) y Bitácora (`auditoria.index`, spec 002) solo para el Superadmin. Se muestran solo cuando su ruta existe, así que aparecen solas al fusionar cada spec. Los roles por proyecto (Aprobador, Miembro) no añaden opciones globales: actúan dentro de cada proyecto.
- **Mensajes flash**: convención `session('exito')`, `session('error')`, `session('aviso')` y `session('info')`, por ejemplo `return back()->with('exito', 'Proyecto creado.')`.
- **Tipografía**: Instrument Sans (la del esqueleto de la 001), empaquetada con npm (`@fontsource-variable/instrument-sans`) en lugar del servicio de fuentes externo que traía el esqueleto.
- **Diálogo**: `<dialog>` nativo abierto con comandos declarativos (`command="show-modal"`); para navegadores sin ellos se carga, solo si hace falta, el polyfill `invokers-polyfill` empaquetado con la app (guía Modern Web Guidance).
- **Página de muestra**: en `/muestra`, solo cuando `APP_ENV=local`.
- **Estilo de la página de estado**: pasa al layout (sin navegación de usuario porque no abre sesión) y se mantiene pública.
- **Recursos sin compilar**: la imagen de Docker no trae Node; los recursos se compilan en el equipo con `npm ci && npm run build` (Node ya lo tiene el equipo). Integrar la compilación en el entorno es de la spec 015.
- **Alcance de accesibilidad**: teclado, foco visible, etiquetas, errores asociados y anuncios de mensajes. La auditoría WCAG 2.2 AA completa es de la 012.
