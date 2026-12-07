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
docker compose ps        # todos los servicios deben aparecer como healthy (ver «Infraestructura»)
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

## Interfaz: estilos, scripts y fuentes

La imagen de Docker no trae Node, así que los recursos de la interfaz (Tailwind, JavaScript y la fuente Instrument Sans) se compilan en tu equipo, con [Node](https://nodejs.org/) 20 o superior:

```bash
npm ci           # la primera vez y cuando cambie package-lock.json
npm run build    # deja CSS, JS y fuentes en public/build (no se versiona)
```

Después de `npm ci` no hace falta internet: todo se sirve desde la propia app, sin CDN. Sin compilar, las páginas se ven sin estilos, pero no fallan. Para trabajar en las vistas, `npm run dev` recarga el navegador al guardar.

Con `APP_ENV=local`, <http://localhost:8000/muestra> enseña el layout y todos los componentes de la base visual (spec 017). Cómo usarlos: [`specs/017-base-visual/contracts/componentes.md`](specs/017-base-visual/contracts/componentes.md).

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

Cada proyecto llegó a su fase con propuestas y aprobaciones reales de su gerente y su Aprobador, así que el historial y la bitácora están completos. Los proyectos de Ejecución, Seguimiento y control y Cierre traen además líneas base aprobadas, tareas con horas, entregables, un riesgo alto, un incidente, un corte de valor ganado (rojo en P4 y verde en P5) y una lección aprendida en P5.

## Herramientas de calidad

Se ejecutan dentro del contenedor `app`:

```bash
docker compose exec app vendor/bin/pint --test       # formato (sin --test, lo corrige)
docker compose exec app vendor/bin/phpstan analyse   # análisis estático (Larastan, nivel 6)
docker compose exec app vendor/bin/pest              # pruebas (base de datos pmbok_test)
docker compose exec app vendor/bin/pest --coverage   # pruebas con cobertura (PCOV)
```

Las pruebas usan la base de datos `pmbok_test`, distinta de la de desarrollo (`pmbok`), así que no borran tus datos. Según la constitución del proyecto (`.specify/memory/constitution.md`), las pruebas se escriben antes que el código.

## Infraestructura

El mismo `docker compose up -d` levanta, junto a la aplicación y MongoDB, los servicios de calidad y observabilidad de la arquitectura (spec 015). Todos se abren solo desde este equipo:

| Servicio | Dirección | Credenciales iniciales | Para qué |
|---|---|---|---|
| SonarQube | <http://localhost:9000> | `admin` / `admin` (pide cambiarla al entrar) | Análisis de calidad y Quality Gate, la misma edición Community que en el CI |
| Grafana | <http://localhost:3000> | `admin` / `admin` | Paneles; ya trae Prometheus como fuente de datos y la carpeta «PMBOK» |
| Prometheus | <http://localhost:9090> | — | Métricas; en **Status → Targets** el objetivo `app` (la app, `/metrics`) debe salir en verde |
| Mailpit | <http://localhost:8025> (SMTP en el 1025) | — | Recibe todo el correo de la app y, más adelante, las alertas; nada sale a internet |

```bash
docker compose up -d --wait   # espera a que los 6 servicios estén sanos
docker compose ps             # todos deben decir (healthy)
```

- **SonarQube tarda de 1 a 3 minutos** en pasar a `healthy`; mientras, `docker compose ps` lo muestra `(health: starting)`.
- **Memoria:** dale a Docker al menos **6 GB** (Docker Desktop → Settings → Resources, o `memory=6GB` en `%UserProfile%\.wslconfig` con WSL2). Con menos, SonarQube se reinicia en bucle.
- **`vm.max_map_count` (Windows con WSL2 y Linux):** el Elasticsearch de SonarQube pide 524288 y Docker Desktop trae 262144. En local no hace falta tocar nada: el Compose desactiva esa comprobación (`SONAR_ES_BOOTSTRAP_CHECKS_DISABLE`). Si prefieres subir el límite de verdad:
  - Windows: `wsl -d docker-desktop -u root sysctl -w vm.max_map_count=524288` (se pierde al reiniciar WSL); para que dure, añade `kernelCommandLine = sysctl.vm.max_map_count=524288` en la sección `[wsl2]` de `%UserProfile%\.wslconfig` y ejecuta `wsl --shutdown`.
  - Linux: `sudo sysctl -w vm.max_map_count=524288` y la línea `vm.max_map_count=524288` en `/etc/sysctl.conf`.
- **Sin internet:** descarga todo una vez con conexión (`docker compose pull --ignore-buildable` y `docker compose build`); después el entorno arranca sin red. Grafana no instala complementos ni busca actualizaciones al arrancar.
- **Configuración versionada:** objetivos de Prometheus en `docker/prometheus/prometheus.yml` (para releerlo sin reiniciar: `curl -X POST http://localhost:9090/-/reload`); fuente de datos y carpeta de Grafana en `docker/grafana/provisioning/`; los paneles versionados van como JSON en `docker/grafana/dashboards/` y aparecen solos en la carpeta «PMBOK». Lo que cambies a mano en esa fuente de datos se pierde: manda el repositorio.
- **Estado:** SonarQube, Grafana, Prometheus y Mailpit guardan sus datos en volúmenes de Docker; `docker compose down` los conserva y `docker compose down -v` los borra.
- **Correo de la app:** `.env.example` apunta el correo a Mailpit (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`). Si tu `.env` es anterior a la spec 015, copia esas líneas de `.env.example`.

## Métricas y prueba de carga

La app mide cada petición y Prometheus la recoge de `GET /metrics` cada 15 s (spec 011):

- `pmbok_http_duracion_segundos`: duración, por método, patrón de ruta (`/proyectos/{proyecto}`, nunca el id) y código de respuesta;
- `pmbok_http_memoria_pico_bytes`: memoria máxima que usó PHP en la petición, por patrón de ruta.

`/metrics` solo responde a la red interna (Prometheus y este equipo); desde cualquier otra dirección no existe (404). Las redes se cambian con `METRICAS_REDES_PERMITIDAS`. No lleva identificadores ni datos de personas. Si la app queda algún día detrás de un proxy inverso, todas las peticiones llegarán desde la IP privada del proxy y entrarían en esas redes: en ese caso, cierra `/metrics` en el proxy o deja en `METRICAS_REDES_PERMITIDAS` solo la red de Prometheus.

El panel **Rendimiento de la aplicación** (Grafana → carpeta «PMBOK») muestra la latencia p95, la tasa de errores 5xx, las peticiones por segundo y la memoria p95. Se edita en `docker/grafana/dashboards/rendimiento.json`, no desde Grafana.

Para generar tráfico, k6 corre en un contenedor de un solo uso (por defecto, 10 usuarios durante 60 s):

```bash
bash .github/scripts/prueba-carga.sh                                       # contra el entorno local
CARGA_USUARIOS=20 CARGA_DURACION=2m bash .github/scripts/prueba-carga.sh   # otra carga
```

- Antes de empezar crea, si no existen, un Superadmin `carga@pmbok.test` (contraseña `carga-local-2026`), un gerente y 5 proyectos (`DatosDeCargaSeeder`). Solo se crean con `APP_ENV` `local`, `testing` o `ci`.
- Deja la ventana de la carga y el resumen de k6 en `coverage/rendimiento/`, y sale con error si no pudo iniciar sesión.
- En unos 15 s el panel muestra la carga.

En cada PR, el CI hace lo mismo en un entorno temporal (`docker-compose.ci.yml`, proyecto `pmbok-ci`): calcula las 4 métricas con Prometheus, captura el panel y lo resume en el comentario del PR. Para reproducirlo en local:

```bash
bash .github/scripts/entorno-rendimiento.sh arrancar        # Prometheus en :19090 y Grafana en :13000
PROYECTO_COMPOSE=pmbok-ci bash .github/scripts/prueba-carga.sh
python .github/scripts/rendimiento_ci.py medir              # coverage/informe/rendimiento.json y la captura
bash .github/scripts/entorno-rendimiento.sh bajar
```

En Windows y macOS, el entorno temporal no usa el volumen de `vendor/` del local: la primera vez lo instala en la carpeta del proyecto y tarda varios minutos (dale margen con `ENTORNO_ESPERA_S=900`), y las peticiones van más lentas. Las cifras que cuentan son las del CI.

## Detener

```bash
docker compose down      # detiene los servicios; los datos (MongoDB, SonarQube, Grafana…) se conservan
docker compose down -v   # además borra todos los datos y las dependencias instaladas
```

## Configuración

`.env` no se versiona; se crea solo desde `.env.example`, que no tiene secretos. Para cambiar algo antes del primer arranque, créalo tú (`cp .env.example .env`) y edítalo. Variables útiles:

| Variable | Por defecto | Para qué |
|---|---|---|
| `APP_PORT` | `8000` | Puerto del equipo donde se abre la aplicación (solo desde este equipo, `127.0.0.1`). Cámbialo si está ocupado (el arranque falla con «port is already allocated» o «ports are not available») y vuelve a ejecutar `docker compose up -d`. |
| `MONGODB_PORT` | `27017` | Puerto del equipo, también solo local, para conectar herramientas como MongoDB Compass. |
| `SONARQUBE_PORT`, `GRAFANA_PORT`, `PROMETHEUS_PORT` | `9000`, `3000`, `9090` | Puertos del equipo de SonarQube, Grafana y Prometheus (solo locales). Dentro del entorno siguen siendo los de siempre. |
| `MAILPIT_WEB_PORT`, `MAILPIT_SMTP_PORT` | `8025`, `1025` | Bandeja web y SMTP de Mailpit en el equipo. La app siempre envía a `mailpit:1025`. |
| `GRAFANA_ADMIN_USER`, `GRAFANA_ADMIN_PASSWORD` | `admin` | Credenciales iniciales de Grafana; solo cuentan en el primer arranque (luego viven en su volumen). |
| `METRICAS_REDES_PERMITIDAS` | redes privadas y bucle local | Quién puede leer `/metrics` (lista de redes separadas por comas). |
| `CARGA_CORREO`, `CARGA_CLAVE` | `carga@pmbok.test`, `carga-local-2026` | Usuario de la prueba de carga (solo desarrollo y CI). |
| `USER_ID`, `GROUP_ID` | `1000` | Solo en Linux: tu UID y GID (`id -u`, `id -g`) si no son 1000. Si no coinciden, el contenedor `app` se detiene con un mensaje que lo explica. |

**Linux con un UID distinto de 1000:** antes del primer arranque, `cp .env.example .env`, descomenta `USER_ID` y `GROUP_ID` con tus valores y arranca con `docker compose up -d --build`.

## Notas

- **`vendor/` vive en un volumen de Docker**, no en tu carpeta: en Windows y macOS leerlo desde la carpeta montada hacía que cada petición tardara unos 2 s. Si tu editor necesita `vendor/` para autocompletar: `docker compose cp app:/var/www/html/vendor ./`.
- Para ejecutar Composer o Artisan: `docker compose exec app composer …` y `docker compose exec app php artisan …`.
- Los contadores de las métricas viven en la memoria compartida de PHP (APCu): se reinician con `docker compose restart app`, que también hace falta si cambias los cubos de `config/metricas.php`.
- Si cambias `composer.lock` (por ejemplo, al traer cambios de otra rama), el contenedor instala las dependencias al reiniciar (`docker compose restart app`), o al momento con `docker compose exec app composer install`.

## Flujo de trabajo

Una rama por spec (`feat/NNN-nombre`), commits en español, un PR por spec con los checks en verde y la revisión de otra persona. Detalle en [`plan.md`](plan.md), sección 8, y en [`CLAUDE.md`](CLAUDE.md).
