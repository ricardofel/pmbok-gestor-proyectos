---
description: "Tareas de la spec 001: base de la aplicación"
---

# Tareas: Base de la aplicación

**Entrada**: documentos de diseño de `specs/001-base-aplicacion/`

**Requisitos previos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Pruebas**: obligatorias y primero (constitución, principio IV): cada prueba se escribe y se ve fallar antes del código que la hace pasar.

**Organización**: por historia de usuario de la spec, para implementar y probar cada una por separado.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (otro archivo, sin dependencias pendientes)
- **[Historia]**: US1, US2 o US3 de `spec.md`
- Rutas relativas a la raíz del repositorio (estructura de `plan.md`)

---

## Fase 1: Preparación

**Propósito**: esqueleto del proyecto y de la imagen.

- [x] T001 Crear el esqueleto de Laravel 13 en la raíz y fijar en `composer.json` `php` ^8.4, `laravel/framework` ^13.0 y `mongodb/laravel-mongodb` ^5.12; sustituir PHPUnit por `pestphp/pest` ^5.4 y `pestphp/pest-plugin-laravel` ^5.0 y añadir `larastan/larastan` ^3.16 (research R10)
- [x] T002 [P] Crear la imagen de la app en `docker/app/Dockerfile` con mongodb 2.x, apcu y pcov, y el script `docker/app/entrypoint.d/20-preparar-laravel.sh` (research R1 a R3)
- [x] T003 [P] Forzar LF en `.gitattributes` y añadir las entradas de Laravel a `.gitignore`, permitiendo `.env.example` (research R9)

---

## Fase 2: Base común (bloquea todas las historias)

- [x] T004 Crear `docker-compose.yml` con los servicios `app` (puerto `127.0.0.1:${APP_PORT:-8000}:8080`, código montado, OPcache con revalidación) y `mongodb` (`mongo:8.0.38`, volumen `mongodb-datos`, puerto `127.0.0.1:${MONGODB_PORT:-27017}`, *healthcheck*); `app` espera a `mongodb` sana (research R3, R4)
- [x] T005 Configurar MongoDB como conexión por defecto en `config/database.php` (sin conexiones SQL), con `MONGODB_URI`, `MONGODB_DATABASE` y `serverSelectionTimeoutMS` (data-model.md, Conexión; research R6)
- [x] T006 Reescribir `.env.example` sin secretos: nombre de la app, `APP_LOCALE=es`, `APP_PORT`, MongoDB, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` (FR-015; research R5, R11); zona horaria `America/Guayaquil` en `config/app.php`
- [x] T007 Quitar SQLite del esqueleto: borrar las migraciones de `database/migrations/`, hacer que `app/Models/User.php` herede de `MongoDB\Laravel\Auth\User` y vaciar `database/seeders/DatabaseSeeder.php` (research R5)
- [x] T008 Configurar Pest: `tests/Pest.php`, `tests/TestCase.php` y `phpunit.xml` con la conexión `mongodb` y la base de datos `pmbok_test`; borrar los `ExampleTest` y `resources/views/welcome.blade.php` (research R7)
- [x] T009 [P] Crear `pint.json` (preset `laravel`, excluye `docs`, `specs`, `.specify` y `.claude`) (research R8)
- [x] T010 [P] Crear `phpstan.neon` con Larastan nivel 6 sobre `app/`, `config/`, `database/`, `routes/` y `tests/` (research R8)

**Punto de control**: `docker compose up -d` arranca los dos servicios.

---

## Fase 3: Historia 1 - Levantar el sistema con un solo comando (P1) 🎯 MVP

**Objetivo**: un solo comando deja en marcha la aplicación y la base de datos.

**Prueba independiente**: escenarios 1 y 5 de [quickstart.md](quickstart.md).

- [x] T011 [US1] Validar el arranque desde cero: sin `.env` ni `vendor/`, `docker compose up -d` crea `.env` con `APP_KEY`, instala dependencias y deja `app` y `mongodb` sanos en `docker compose ps`; repetir el comando no falla (escenarios de aceptación 1 y 2)
- [x] T012 [US1] Validar que los datos de MongoDB sobreviven a `docker compose down` y `up -d` (escenario 5 de quickstart, FR-003)

**Punto de control**: Historia 1 funciona sola.

---

## Fase 4: Historia 2 - Página de estado (P1)

**Objetivo**: `/estado` dice si la aplicación y la base de datos funcionan; `/` lleva a ella.

**Prueba independiente**: escenarios 2 y 3 de [quickstart.md](quickstart.md).

### Pruebas de la Historia 2 (primero, deben fallar)

- [x] T013 [P] [US2] Prueba unitaria de `EstadoDelSistema` en `tests/Unit/EstadoDelSistemaTest.php`: `funcionaTodo()` y `codigoHttp()` (200 y 503) según data-model.md `EstadoDelSistema.baseDeDatosDisponible`, y conserva `EstadoDelSistema.comprobadoEn`
- [x] T014 [P] [US2] Prueba de `ComprobadorDeEstado` en `tests/Feature/ComprobadorDeEstadoTest.php`: con MongoDB disponible devuelve disponible; con la conexión apuntando a un puerto sin servidor devuelve no disponible y registra un aviso en el log
- [x] T015 [P] [US2] Prueba de la página en `tests/Feature/PaginaEstadoTest.php` según [contracts/pagina-estado.md](contracts/pagina-estado.md): 200 con «conectada»; 503 con «no disponible»; sin cadena de conexión, servidor ni mensaje de excepción; `Cache-Control: no-store`; `lang="es"`; `/` redirige a `/estado`

### Implementación de la Historia 2

- [x] T016 [US2] Crear el objeto de valor `app/Services/EstadoDelSistema.php` (data-model.md `EstadoDelSistema.baseDeDatosDisponible` y `EstadoDelSistema.comprobadoEn`)
- [x] T017 [US2] Crear `app/Services/ComprobadorDeEstado.php`: `ping` a la conexión `mongodb` en cada llamada; captura solo `MongoDB\Driver\Exception\Exception` y la registra sin mostrarla (FR-005, FR-007)
- [x] T018 [US2] Crear el controlador invocable `app/Http/Controllers/EstadoController.php`: responde la vista con `codigoHttp()` y `Cache-Control: no-store` (FR-006)
- [x] T019 [US2] Crear la vista `resources/views/estado.blade.php`: en español, estado en texto, estilos propios en línea y sin CDN (FR-004, FR-009)
- [x] T020 [US2] Definir las rutas en `routes/web.php`: `GET /` redirige a `estado`; `GET /estado` con nombre `estado` (FR-008)
- [x] T021 [US2] Validar en el navegador los escenarios 2 y 3 de [quickstart.md](quickstart.md), incluida la vuelta a «conectada» al arrancar de nuevo MongoDB

**Punto de control**: Historias 1 y 2 funcionan.

---

## Fase 5: Historia 3 - Herramientas de calidad desde el primer día (P2)

**Objetivo**: Pint, Larastan y Pest pasan dentro del contenedor y fallan cuando deben.

**Prueba independiente**: escenario 4 de [quickstart.md](quickstart.md).

- [x] T022 [P] [US3] Prueba en `tests/Feature/EntornoDePruebasTest.php`: las pruebas usan la base de datos `pmbok_test`, distinta de la de desarrollo (FR-013)
- [x] T023 [US3] Ejecutar `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` y `vendor/bin/pest` dentro de `app` y corregir hasta dejar las tres en verde (FR-011)
- [x] T024 [US3] Comprobar que cada herramienta falla con un error introducido a propósito (formato, tipo y prueba) y deshacer el error (escenario de aceptación 4)

---

## Fase 6: Cierre

- [x] T025 [P] Escribir `README.md` en la raíz: requisitos, arranque y parada, página de estado, herramientas de calidad, cambio de puerto, permisos en Linux y enlaces a `docs/` y `plan.md` (FR-016)
- [x] T026 [P] Actualizar `CLAUDE.md` (estado del proyecto y comandos) y la sección 10 de `plan.md` (filas de `controladores`, `modelos` y `mongodb`)
- [x] T027 Recorrer [quickstart.md](quickstart.md) completo y anotar los tiempos de SC-001 y SC-003 en el PR
- [x] T028 Comprobar la cobertura con `vendor/bin/pest --coverage` (Services al 100 %)

---

## Dependencias y orden

- **Fase 1** → **Fase 2** → historias. T009 y T010 en paralelo con T004 a T008.
- **Historia 1** solo necesita la Fase 2.
- **Historia 2** necesita la Fase 2; sus pruebas (T013 a T015) van antes que T016 a T020.
- **Historia 3** necesita las Historias 1 y 2 (las herramientas se ejecutan sobre su código).
- **Cierre** al final.

### Paralelo

```text
# Pruebas de la Historia 2, a la vez:
T013 tests/Unit/EstadoDelSistemaTest.php
T014 tests/Feature/ComprobadorDeEstadoTest.php
T015 tests/Feature/PaginaEstadoTest.php
```

## Estrategia

1. MVP: Fases 1 y 2 y la Historia 1 (el entorno arranca).
2. Historia 2: la página de estado, test-first.
3. Historia 3: herramientas de calidad en verde.
4. Cierre: README, `CLAUDE.md`, `plan.md` y validación completa.
