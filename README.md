# Gestor de proyectos de software PMBOK

Aplicación web para gestionar proyectos de software según la **7.ª edición del PMBOK**: portafolio, fases (Inicio, Planificación, Ejecución, Seguimiento y control, Cierre), líneas base, valor ganado y cuadro de mando integral. Proyecto académico de Arquitectura de Software (UTPL).

- **Arquitectura** (modelo 4+1, decisiones y diagramas UML): [`docs/`](docs/README.md)
- **Hoja de ruta y reparto de specs** (SDD con Spec Kit): [`plan.md`](plan.md)
- **Especificaciones**: [`specs/`](specs/), una carpeta por spec
- **Guía de uso por rol** (Superadmin, gerente, Aprobador y Miembro): [`GUIA-DE-USO.md`](GUIA-DE-USO.md)

**Stack:** Laravel 13 sobre PHP 8.4 (PHP-FPM con Nginx), MongoDB 8.0 con `mongodb/laravel-mongodb`, Blade y Tailwind, Pest, Larastan y Pint, todo en Docker Compose.

## Requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (o Docker Engine con el plugin Compose) en marcha.
- git.

No hace falta instalar PHP, Composer ni MongoDB: viven en los contenedores.

## Arrancar

```bash
git clone https://github.com/ricardofel/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d
```

La primera vez descarga las imágenes, construye la de la aplicación e instala las dependencias (unos minutos). Al arrancar, el contenedor `app` crea `.env` a partir de `.env.example`, instala las dependencias de Composer si faltan y genera la clave de la aplicación. Las siguientes veces arranca en segundos y no necesita internet.

```bash
docker compose ps        # app y mongodb deben aparecer como healthy
docker compose logs app  # qué hizo al arrancar
```

## Página de estado

Abre <http://localhost:8000/estado>: dice si la aplicación funciona y si está conectada a MongoDB. Responde **200** si todo funciona y **503** si la base de datos no responde, así que también sirve para comprobaciones automáticas. No pide sesión.

## Primer acceso

Con la base de datos vacía nadie puede entrar. Crea el primer Superadmin desde la consola (pide nombre, correo y contraseña):

```bash
docker compose exec app php artisan usuarios:crear-superadmin
```

Después abre <http://localhost:8000> e inicia sesión. El Superadmin da de alta al resto de personas en «Usuarios»; cada una recibe un enlace para elegir su contraseña. En «Proyectos» registra los proyectos con su gerente; el gerente arma el equipo (Aprobador y Miembros) y propone el avance de fase. El «Cuadro de mando» del menú (Superadmin) resume el portafolio, y cada proyecto tiene el suyo para su gerente.

Al traer cambios con migraciones nuevas, aplícalas: `docker compose exec app php artisan migrate`.

Mientras no exista el simulador de correo (spec 015), los correos se escriben en el registro de la aplicación. Para sacar el último enlace de contraseña:

```bash
docker compose exec app grep -o "http[^ <\"]*restablecer-contrasena[^ <\"]*" storage/logs/laravel.log | tail -1
```

## Datos de demostración

Para la demo o para probar con datos, carga el conjunto de la spec 013 con un solo comando (tarda unos segundos):

```bash
docker compose exec app php artisan demo:reiniciar          # pide confirmación
docker compose exec app php artisan demo:reiniciar --force  # sin preguntar
```

> **Atención:** el comando **borra TODOS los datos** de la base y vuelve a cargar la demo. No lo uses nunca en producción ni sobre datos que quieras conservar.

Todos los usuarios de la demo entran con la misma contraseña, ficticia y válida solo para estos datos: **`demo-pmbok-2026`**.

| Correo | Rol | Proyecto |
|---|---|---|
| `superadmin@example.com` | Superadmin | Todos, en lectura |
| `gerente1@example.com` | Gerente de proyecto | P1 y P2 |
| `gerente2@example.com` | Gerente de proyecto | P3 y P4 |
| `gerente3@example.com` | Gerente de proyecto | P5 |
| `aprobador1@example.com` a `aprobador5@example.com` | Aprobador | P1 a P5, uno en cada proyecto y en ese orden |
| `miembro1@example.com` a `miembro10@example.com` | Miembro | Dos en cada proyecto: 1 y 2 en P1, 3 y 4 en P2, y así sucesivamente |

| Proyecto | Fase | Semáforo |
|---|---|---|
| P1 · Portal de trámites en línea | Inicio | Verde |
| P2 · App móvil de citas médicas | Planificación | Verde |
| P3 · Sistema de inventario de bodega | Ejecución | Amarillo (35 días en la fase) |
| P4 · Migración del ERP financiero | Seguimiento y control | Rojo (65 días en la fase) |
| P5 · Intranet de recursos humanos | Cierre | Verde, con todo listo para cerrar |

Cada proyecto llegó a su fase con propuestas y aprobaciones reales de su gerente y su Aprobador, así que el historial y la bitácora están completos. Los artefactos de cada fase (acta, EDT, tareas, valor ganado…) se añadirán a la demo a medida que se fusionen las specs 004 a 009.

## Herramientas de calidad

Se ejecutan dentro del contenedor `app`:

```bash
docker compose exec app vendor/bin/pint --test       # formato (sin --test, lo corrige)
docker compose exec app vendor/bin/phpstan analyse   # análisis estático (Larastan, nivel 6)
docker compose exec app vendor/bin/pest              # pruebas (base de datos pmbok_test)
docker compose exec app vendor/bin/pest --coverage   # pruebas con cobertura (PCOV)
```

Las pruebas usan la base de datos `pmbok_test`, distinta de la de desarrollo (`pmbok`), así que no borran tus datos. Según la constitución del proyecto (`.specify/memory/constitution.md`), las pruebas se escriben antes que el código.

## Detener

```bash
docker compose down      # detiene los servicios; los datos de MongoDB se conservan
docker compose down -v   # además borra los datos de MongoDB y las dependencias instaladas
```

## Configuración

`.env` no se versiona; se crea solo desde `.env.example`, que no tiene secretos. Para cambiar algo antes del primer arranque, créalo tú (`cp .env.example .env`) y edítalo. Variables útiles:

| Variable | Por defecto | Para qué |
|---|---|---|
| `APP_PORT` | `8000` | Puerto del equipo donde se abre la aplicación (solo desde este equipo, `127.0.0.1`). Cámbialo si está ocupado (el arranque falla con «port is already allocated» o «ports are not available») y vuelve a ejecutar `docker compose up -d`. |
| `MONGODB_PORT` | `27017` | Puerto del equipo, también solo local, para conectar herramientas como MongoDB Compass. |
| `USER_ID`, `GROUP_ID` | `1000` | Solo en Linux: tu UID y GID (`id -u`, `id -g`) si no son 1000. Si no coinciden, el contenedor `app` se detiene con un mensaje que lo explica. |

**Linux con un UID distinto de 1000:** antes del primer arranque, `cp .env.example .env`, descomenta `USER_ID` y `GROUP_ID` con tus valores y arranca con `docker compose up -d --build`.

## Notas

- **`vendor/` vive en un volumen de Docker**, no en tu carpeta: en Windows y macOS leerlo desde la carpeta montada hacía que cada petición tardara unos 2 s. Si tu editor necesita `vendor/` para autocompletar: `docker compose cp app:/var/www/html/vendor ./`.
- Para ejecutar Composer o Artisan: `docker compose exec app composer …` y `docker compose exec app php artisan …`.
- Si cambias `composer.lock` (por ejemplo, al traer cambios de otra rama), el contenedor instala las dependencias al reiniciar (`docker compose restart app`), o al momento con `docker compose exec app composer install`.

## Flujo de trabajo

Una rama por spec (`feat/NNN-nombre`), commits en español, un PR por spec con los checks en verde y la revisión de otra persona. Detalle en [`plan.md`](plan.md), sección 8, y en [`CLAUDE.md`](CLAUDE.md).
