# Plan de implementación: Base visual: layout, navegación, tema y componentes

**Rama**: `feat/017-base-visual` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/017-base-visual/spec.md` y ficha 017 de `plan.md` (sección 7.2).

## Resumen

Un layout Blade común (cabecera, navegación por rol, migas, zona de mensajes), un tema de Tailwind 4 en un solo archivo con la paleta por defecto desactivada, nueve componentes Blade anónimos y uno de clase (la navegación), la vista de inicio de sesión, las páginas 403, 404 y 500, y una página de muestra solo en local. Fuentes y polyfill empaquetados con npm: nada se carga de internet. Decisiones en [research.md](research.md); interfaz pública en [contracts/componentes.md](contracts/componentes.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (Laravel 13), JavaScript ES modules, CSS con Tailwind 4

**Dependencias principales**: Blade, Tailwind CSS 4 con `@tailwindcss/vite`, Vite 8 con `laravel-vite-plugin`. Nuevas: `@fontsource-variable/instrument-sans` (fuente local, R3) e `invokers-polyfill` (respaldo del diálogo, cargado solo si falta, R4)

**Almacenamiento**: no aplica (sin datos)

**Pruebas**: Pest 5 (vistas renderizadas con `get()` y `blade()`); prueba de recorrido de archivos para el tema y los CDN

**Plataforma**: navegadores de escritorio actuales (Baseline); Docker Compose para PHP, Node en el equipo para compilar los recursos

**Tipo de proyecto**: aplicación web MVC con renderizado en el servidor

**Objetivos de rendimiento**: sin peticiones externas; un CSS y un JS por página

**Restricciones**: sin internet en la demo; sin colores fuera del tema; sin modo oscuro ni animaciones

**Escala/alcance**: 1 layout, 11 componentes, 6 vistas (login, 403, 404, 500, muestra y estado)

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Semáforo e insignias pensados para fases y valor ganado; no toca el dominio. | No aplica |
| II. Aislamiento y mínimo privilegio | La navegación oculta lo que el rol no puede usar (solo presentación: la autorización real sigue en Policies, 002). La 403 del tema muestra el acceso denegado. | Cumple |
| III. Trazabilidad | Sin acciones que auditar (el inicio de sesión real y su auditoría son de la 002). | No aplica |
| IV. Test-first | Pruebas de Pest de layout, navegación, componentes, login, errores, muestra, tema y CDN escritas antes de las vistas (`tasks.md`). | Cumple |
| V. Calidad continua | `npm run build`, Pint, Larastan y Pest en verde; la prueba de colores corre en el CI. | Cumple |
| VI. Usabilidad y presentación | Es la spec que lo materializa: un layout, un tema, componentes, estados vacíos, errores por campo, sin internet, teclado y foco visibles. | Cumple |
| VII. MVC simple | Vistas y un componente de clase sin lógica de negocio. Dos dependencias npm nuevas, justificadas en research R3 y R4. Sin cambios de arquitectura. | Cumple |
| VIII. Specs pequeñas | Valor demostrable en la página de muestra y en el login. | Cumple |
| Restricciones técnicas | Blade + Tailwind compilado con Vite y `<dialog>` nativo, como fija la constitución. | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/017-base-visual/
├── spec.md
├── plan.md              # este archivo
├── research.md          # decisiones técnicas (fase 0)
├── quickstart.md        # cómo validar la spec
├── contracts/
│   └── componentes.md   # interfaz del layout y los componentes
├── checklists/
│   └── requirements.md
└── tasks.md
```

No hay `data-model.md`: la spec no guarda datos.

### Código

```text
resources/
├── css/
│   ├── tema.css                 # el tema: único sitio con colores, tipografía, radios y sombras
│   └── app.css                  # Tailwind + tema + fuente + estilos base (foco, diálogo)
├── js/app.js                    # respaldo de los comandos del diálogo
└── views/
    ├── components/
    │   ├── layout.blade.php
    │   ├── navegacion.blade.php  (vista del componente de clase)
    │   ├── migas.blade.php
    │   ├── mensajes-flash.blade.php
    │   ├── boton, campo, tabla, tarjeta, insignia, semaforo, mensaje,
    │   │   estado-vacio, dialogo-confirmacion, pagina-error (.blade.php)
    ├── auth/login.blade.php
    ├── errors/{403,404,500}.blade.php
    ├── muestra.blade.php
    └── estado.blade.php         # 001, pasa al layout
app/View/Components/Navegacion.php
routes/web.php                   # GET /login y GET /muestra
tests/
├── fixtures/vite.hot
├── TestCase.php                 # Vite «hot» de prueba
├── Feature/BaseVisual/…         # layout, navegación, componentes, login, errores, muestra, estado
└── Unit/{TemaTest,SinCdnTest}.php
```

**Decisión de estructura**: componentes anónimos (solo vista) salvo la navegación, que tiene lógica de roles y rutas y se prueba aparte. `vite.config.js` pierde `bunny()`.

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
