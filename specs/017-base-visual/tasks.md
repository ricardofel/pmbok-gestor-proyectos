---
description: "Tareas de la spec 017: base visual"
---

# Tareas: Base visual: layout, navegación, tema y componentes

**Entrada**: documentos de diseño de `specs/017-base-visual/`

**Requisitos previos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [contracts/componentes.md](contracts/componentes.md), [quickstart.md](quickstart.md)

**Pruebas**: obligatorias y primero (constitución, principio IV): cada prueba se escribe y se ve fallar antes del código que la hace pasar.

**Organización**: por historia de usuario de la spec.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (otro archivo, sin dependencias pendientes)
- **[Historia]**: US1 a US4 de `spec.md`

---

## Fase 1: Preparación

- [x] T001 Añadir `@fontsource-variable/instrument-sans` e `invokers-polyfill` a `package.json`, versionar `package-lock.json` y quitar `bunny()` de `vite.config.js` (research R3, R4)
- [x] T002 [P] Crear `tests/fixtures/vite.hot` y hacer que `tests/TestCase.php` apunte Vite a él (research R7)

## Fase 2: Base común (bloquea todas las historias)

- [x] T003 Prueba (roja) `tests/Unit/TemaTest.php`: sin valores arbitrarios de color ni colores escritos a mano fuera de `resources/css/tema.css`; el tema desactiva la paleta por defecto (US4, FR-006, FR-013)
- [x] T004 [P] Prueba (roja) `tests/Unit/SinCdnTest.php`: sin dominios de CDN ni de fuentes en `resources/` y `vite.config.js`; `app.css` importa la fuente local (US4, FR-014)
- [x] T005 Crear `resources/css/tema.css` y reescribir `resources/css/app.css` (tema, fuente, foco visible, diálogo) (R1, R3, R4)
- [x] T006 Reescribir `resources/js/app.js` con la carga condicional del polyfill (R4)

## Fase 3: Historia 1 - Estructura común (P1)

- [x] T007 [US1] Pruebas (rojas) `tests/Feature/BaseVisual/LayoutTest.php`: cabecera, salto al contenido, `lang="es"`, migas con página actual, mensajes flash por tipo y aviso de errores, recursos de Vite, sin `@vite` sin compilar (FR-001, FR-003 a FR-005, FR-015)
- [x] T008 [P] [US1] Pruebas (rojas) `tests/Feature/BaseVisual/NavegacionTest.php`: opciones por rol, ocultas sin ruta, actual marcada, sin navegación sin sesión (FR-002)
- [x] T009 [US1] Crear `app/View/Components/Navegacion.php` y `resources/views/components/navegacion.blade.php`
- [x] T010 [US1] Crear `components/layout.blade.php`, `migas.blade.php`, `mensajes-flash.blade.php` y `mensaje.blade.php`

## Fase 4: Historia 2 - Componentes y página de muestra (P1)

- [x] T011 [US2] Pruebas (rojas) `tests/Feature/BaseVisual/ComponentesTest.php`: botón, campo con error, tabla, tarjeta, insignia, semáforo, estado vacío y diálogo (FR-007 a FR-009)
- [x] T012 [P] [US2] Pruebas (rojas) `tests/Feature/BaseVisual/PaginaMuestraTest.php`: todos los componentes en local, 404 fuera de local (FR-012)
- [x] T013 [US2] Crear los componentes `boton`, `campo`, `tabla`, `tarjeta`, `insignia`, `semaforo`, `estado-vacio` y `dialogo-confirmacion`
- [x] T014 [US2] Crear `resources/views/muestra.blade.php` y la ruta `GET /muestra` en `routes/web.php`

## Fase 5: Historia 3 - Inicio de sesión y errores (P1)

- [x] T015 [US3] Pruebas (rojas) `tests/Feature/BaseVisual/InicioSesionTest.php`: layout, campos, destino `POST /login`, error por campo y correo conservado (FR-010)
- [x] T016 [P] [US3] Pruebas (rojas) `tests/Feature/BaseVisual/PaginasErrorTest.php`: 403, 404 y 500 con el layout y sin datos internos (FR-011)
- [x] T017 [US3] Crear `resources/views/auth/login.blade.php` y la ruta `GET /login` (nombre `login`, solo invitados)
- [x] T018 [US3] Crear `components/pagina-error.blade.php` y `errors/403`, `404` y `500`

## Fase 6: Historia 4 y página de estado (P2)

- [x] T019 [US4] Prueba (roja) en `tests/Feature/PaginaEstadoTest.php`: la página de estado usa el layout (FR-016)
- [x] T020 [US4] Pasar `resources/views/estado.blade.php` al layout y los componentes

## Fase 7: Cierre

- [x] T021 `npm run build`, Pest, Pint y Larastan en verde; revisar la página de muestra en el navegador
- [x] T022 Nota en el README sobre `npm ci && npm run build` y la página de muestra
