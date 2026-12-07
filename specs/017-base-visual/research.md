# Investigación: Base visual (spec 017)

Decisiones técnicas de la fase 0. Guías consultadas con la skill `modern-web-guidance` (Modern Web Guidance): `dialog`, `declarative-dialog-popover-control` y `forms`.

## R1. Dónde vive el tema

- **Decisión**: un solo archivo, `resources/css/tema.css`, con el bloque `@theme` de Tailwind 4: colores, tipografía, radios y sombras. `resources/css/app.css` lo importa junto con Tailwind y los estilos base (foco, diálogo).
- **Paleta cerrada**: el tema empieza con `--color-*: initial`, que elimina la paleta por defecto de Tailwind. Solo existen `blanco`, `negro`, `marca`, `neutro`, `exito`, `aviso`, `peligro` e `info` (escala 50 a 900). Una clase como `bg-red-500` no genera CSS, así que usar un color ajeno al tema «no funciona» y se nota al instante.
- **Alternativas descartadas**: `tailwind.config.js` (Tailwind 4 se configura en CSS; añadir el archivo JS sería configuración legada); variables CSS sueltas fuera de `@theme` (no generarían utilidades).

## R2. Comprobación de colores fuera del tema

- **Decisión**: una prueba de Pest (`tests/Unit/TemaTest.php`) recorre `resources/views/**/*.blade.php` y `resources/css/**/*.css` y falla si encuentra valores arbitrarios de Tailwind con color (`bg-[#...]`, `text-[rgb(...)]`, `[color:...]`, etc.) o colores escritos a mano (`#abc`, `rgb()`, `hsl()`, `oklch()`) fuera de `resources/css/tema.css`. Corre con las demás pruebas, así que también en el CI (016).
- **Alternativa descartada**: un script de Node aparte: añadiría otro paso al CI sin ventaja.

## R3. Fuentes sin internet

- **Decisión**: `@fontsource-variable/instrument-sans` (npm) importado en `app.css`. Vite copia los `.woff2` a `public/build/assets` y los sirve la app. Se quita `bunny()` de `vite.config.js`, que descargaba la fuente de `fonts.bunny.net` al compilar.
- **Por qué Instrument Sans**: es la del esqueleto de la 001; variable (un archivo para todos los pesos) y con caracteres latinos completos (tildes, ñ).
- **Comprobación**: una prueba de Pest busca dominios de CDN o de fuentes externas (`fonts.googleapis`, `fonts.bunny`, `cdn.`, `unpkg`, `jsdelivr`, `esm.run`, `cdnjs`) en `resources/`, `vite.config.js` y el HTML del layout.

## R4. Diálogo de confirmación

- **Decisión**: `<dialog>` modal con `aria-labelledby` hacia su `<h1>`, abierto con `command="show-modal"`/`commandfor` y cerrado con `command="close"` (`type="button"`) en Cancelar, que lleva `autofocus` (opción segura). Confirmar es el `submit` de un `<form method="POST">` con `@csrf` y `@method`. Sin `role="dialog"`, `aria-modal`, trampa de foco ni manejador de Escape: los da el navegador.
- **Respaldo**: los comandos declarativos son Baseline «newly available» (diciembre de 2025). Según la guía, `resources/js/app.js` carga `invokers-polyfill` solo si falta `commandForElement` en `HTMLButtonElement.prototype`; Vite lo empaqueta en un trozo aparte, servido por la app. Es la única dependencia nueva de JavaScript (unos pocos KB y solo en navegadores antiguos).
- **CSS obligatorio de la guía**: `dialog:modal { overscroll-behavior: contain }` y `dialog::backdrop { overflow: hidden; overscroll-behavior: contain }`.

## R5. Campo con error

- **Decisión**: `<label for>` antes del control; `required` y marca visual «*» con texto oculto «(obligatorio)»; ayuda y error enlazados con `aria-describedby`; `aria-invalid="true"` solo cuando hay error del servidor; el error lleva un icono de texto (no solo color). Valor con `old()`. Los mensajes de validación en español son de cada Form Request (y del idioma `es`).

## R6. Navegación por rol

- **Decisión**: componente de clase `App\View\Components\Navegacion` con una lista de opciones (texto, nombre de ruta, roles). Muestra una opción si el usuario tiene el rol (o la opción es común) y si la ruta existe (`Route::has`). Marca la actual con `aria-current="page"` cuando `request()->routeIs()` coincide con el prefijo de la ruta.
- **Rol**: atributo `rol` del usuario, texto o enum respaldado. Lo fija la 002.

## R7. Recursos sin compilar y pruebas

- **Decisión**: el layout solo emite `@vite` si hay un servidor de desarrollo de Vite (`Vite::isRunningHot()`) o un manifiesto (`Vite::manifestHash()`); si no, la página se ve sin estilos en lugar de lanzar `ViteManifestNotFoundException` (crítico en las páginas de error y en la de estado).
- **Pruebas**: `tests/TestCase.php` apunta Vite a un archivo «hot» de prueba (`tests/fixtures/vite.hot`), así el HTML de las pruebas incluye las etiquetas de `app.css` y `app.js` sin compilar nada (también en el CI).

## R8. Página de muestra solo en local

- **Decisión**: ruta `GET /muestra` (nombre `muestra`) siempre registrada que responde 404 salvo con `APP_ENV=local` (`abort_unless(app()->isLocal(), 404)`). Registrarla siempre permite probar los dos casos.

## R9. Páginas de error

- **Decisión**: `resources/views/errors/403.blade.php`, `404` y `500`, que Laravel usa por convención. Las tres usan el componente `x-pagina-error`, que monta el layout. Con `APP_DEBUG=false`, un error interno muestra la 500 del tema; con depuración, Laravel muestra su página de depuración (solo en local).

## R10. Página de estado (001)

- **Decisión**: pasa al layout con la tarjeta, la insignia y el mensaje del tema. El layout no abre sesión: lee `auth()` y `session()` solo si la sesión ya está iniciada, así que la página sigue sin fijar cookies.
