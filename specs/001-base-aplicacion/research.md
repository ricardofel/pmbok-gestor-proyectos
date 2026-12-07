# Investigación: Base de la aplicación (spec 001)

Decisiones técnicas de la spec 001. Las versiones se comprobaron el 2026-12-07 instalándolas en el contenedor (no solo en la documentación).

## R1. Servidor web delante de PHP-FPM y puerto de la aplicación (`P-07`)

- **Decisión**: Nginx y PHP-FPM en el **mismo contenedor** `app`, con la imagen base `serversideup/php:8.4-fpm-nginx-trixie-v5.2.4` (PHP 8.4.28, Composer 2.11, Debian trixie). Nginx escucha en el puerto **8080** del contenedor; Compose lo publica en el **8000** del equipo, configurable con `APP_PORT`, y solo en `127.0.0.1`: en desarrollo `APP_DEBUG=true`, y un error mostraría trazas a cualquiera de la red local.
- **Por qué**:
  - `docs/arquitectura.json` tiene un solo nodo `app` por entorno (local, CI y producción). Un contenedor Nginx aparte sería un nodo nuevo que `C-7` obliga a justificar y que cambiaría los diagramas.
  - La ficha pide PHP-FPM, así que se descartan el servidor de desarrollo de PHP (`php artisan serve`, un solo proceso) y FrankenPHP u Octane (no son PHP-FPM).
  - La imagen ya trae Nginx configurado para Laravel, PHP-FPM, Composer, `install-php-extensions`, un usuario sin privilegios y un *healthcheck*. Escribir lo mismo sobre `php:8.4-fpm` (Nginx, supervisor, permisos) es más código que mantener sin ganar nada.
  - 8000 es el puerto habitual de Laravel en local y no choca con los de `S-02` (27017, 9090, 3000, 9000, 9093, 1025, 8081).
- **Alternativas descartadas**: `php:8.4-fpm` + Nginx + supervisor escritos a mano; contenedor Nginx separado; `php artisan serve`; FrankenPHP.
- **Pendiente para `docs/`**: `P-07` queda resuelto en lo que toca al servidor web y al puerto. La ruta de métricas sigue abierta para la spec 011. Se propone recogerlo como `DE-20` en un PR de documentación aparte (`CLAUDE.md`: `docs/` solo cambia en PRs de documentación).

## R2. Extensiones de PHP

- **Decisión**: `install-php-extensions mongodb-^2 apcu pcov`. Quedan instaladas mongodb 2.5.10, apcu 5.1.28 y pcov 1.0.12.
- **Por qué**: mongodb 2.x es la que exige `RS-03` y la constitución; APCu la usará el exportador de métricas de la spec 011 (`S-12`); PCOV da la cobertura de Pest.
- **Alternativas descartadas**: Xdebug para la cobertura (más lento; no hace falta depurar en el contenedor).

## R3. Código montado y preparación al arrancar

- **Decisión**: en local, el código del repositorio se monta en `/var/www/html`. Un script de arranque (`docker/app/entrypoint.d/20-preparar-laravel.sh`) crea `.env` desde `.env.example` si falta, ejecuta `composer install` si falta `vendor/` o si `composer.lock` cambió, y genera `APP_KEY` si está vacía.
- **Por qué**: así `docker compose up -d` basta en un clon limpio (FR-001) y los cambios en el código se ven sin reconstruir la imagen. Después de la primera instalación, `composer install` no necesita internet (SC-005).
- **`vendor/` en un volumen de Docker** (`app-vendor`), no en la carpeta montada: con el código en una carpeta de Windows (o macOS), Docker Desktop tarda en leer cada archivo, y Laravel lee cientos de `vendor/` en cada petición. Medido: unos 2 s por petición con `vendor/` montado y unos 0,12 s con el volumen. El coste es que el editor del equipo no ve `vendor/`; quien lo necesite para el autocompletado lo copia con `docker compose cp app:/var/www/html/vendor ./` (está en `.gitignore`).
- **Alternativas descartadas**: imagen de producción con el código copiado y `composer install` en el `Dockerfile`. Es lo que necesitará la spec 014 (Nivel 3); hoy solo añadiría una segunda forma de arrancar.
- **Permisos**: en Linux, `www-data` adopta el UID y GID del usuario del equipo (argumentos `USER_ID` y `GROUP_ID`, 1000 por defecto) para escribir en `storage/` y `bootstrap/cache/`. En Windows y macOS, Docker Desktop ya lo resuelve.

## R4. MongoDB en local

- **Decisión**: imagen `mongo:8.0.38`, volumen con nombre `mongodb-datos` (FR-003), *healthcheck* con `mongosh` y `app` que espera a que MongoDB esté sana (`depends_on: condition: service_healthy`). Puerto publicado solo en `127.0.0.1:27017` (configurable con `MONGODB_PORT`) para usar herramientas como Compass. Sin autenticación en local.
- **Por qué**: una versión de parche fija hace el entorno reproducible (FR-014). Con el puerto ligado a `127.0.0.1`, la base de datos no es accesible desde otros equipos de la red, así que la autenticación solo añadiría secretos que gestionar. Producción (014) la activará.
- **Alternativas descartadas**: `mongo:8.0` sin parche fijo; autenticación con usuario y contraseña en `.env` (en un clon limpio Compose aún no tiene `.env`, así que la contraseña acabaría con un valor por defecto en el repositorio).

## R5. Sesiones, caché, colas y modelo de usuario

- **Decisión**: `SESSION_DRIVER=file`, `CACHE_STORE=file` y `QUEUE_CONNECTION=sync`. Se eliminan las tres migraciones SQL del esqueleto (`users`, `cache`, `jobs`) y el modelo `User` pasa a heredar de `MongoDB\Laravel\Auth\User`.
- **Por qué**: el esqueleto de Laravel 13 usa SQLite para todo; en este proyecto la única base de datos es MongoDB (`RS-03`). Usuarios, sesiones y su almacenamiento son de la spec 002, que decidirá si guarda las sesiones en MongoDB. Hasta entonces la página de estado no depende de nada más que de la propia comprobación.
- **Alternativas descartadas**: mantener SQLite para sesiones y caché (una segunda base de datos que la arquitectura no tiene).

## R6. Comprobación de la base de datos

- **Decisión**: un Service `ComprobadorDeEstado` envía `ping` a MongoDB en cada petición (FR-005) y devuelve un `EstadoDelSistema` (objeto de valor, no se guarda). El controlador responde 200 si la base de datos responde y 503 si no (FR-006), con `Cache-Control: no-store`. La conexión usa `serverSelectionTimeoutMS=2000` y `connectTimeoutMS=2000` para que, con la base de datos caída, la página no espere los 30 s (selección de servidor) ni los 10 s (conexión) por defecto del driver. Medido en Docker Desktop: unos 2 s si el proceso de MongoDB no responde y unos 4 s si el contenedor está detenido, porque entonces el tiempo se va en resolver el nombre `mongodb`, que el driver no controla.
- **Por qué**: `ping` es el comando estándar de MongoDB para comprobar la conexión, no lee datos y funciona sin colecciones. Solo se capturan las excepciones del driver (`MongoDB\Driver\Exception\Exception`) y se registran en el log del servidor; la página no muestra el mensaje (FR-007).
- **Alternativas descartadas**: la ruta `/up` de Laravel (no comprueba la base de datos; se mantiene como comprobación de vida); una respuesta JSON aparte (nada la necesita todavía).

## R7. Pruebas

- **Decisión**: Pest 5.4 con `pestphp/pest-plugin-laravel` 5.0, sin PHPUnit directo. Las pruebas usan la base de datos `pmbok_test` en el mismo servidor MongoDB (FR-013), fijada en `phpunit.xml`. El caso «base de datos no disponible» apunta la conexión a un puerto sin servidor (`mongodb://127.0.0.1:1`) con un tiempo de espera corto: se prueba el comportamiento real del driver, sin simularlo.
- **Por qué**: Pest es lo que fija la constitución; una base de datos de pruebas separada evita que las pruebas borren los datos de desarrollo.

## R8. Análisis estático y formato

- **Decisión**: Larastan 3.16 (PHPStan) en **nivel 6** sobre `app/`, `config/`, `database/`, `routes/` y `tests/`; Pint 1.32 con el preset `laravel`.
- **Por qué**: el nivel 6 exige tipos en parámetros y retornos sin obligar a anotar cada colección de Eloquent, que con modelos de MongoDB genera mucho ruido. Se puede subir más adelante. El preset `laravel` es el estilo del propio framework.

## R9. Finales de línea

- **Decisión**: `.gitattributes` fuerza LF en todos los archivos de texto (`* text=auto eol=lf`).
- **Por qué**: en Windows, git convertía a CRLF al hacer checkout. El contenedor Linux lee los archivos montados: Pint marcaría todos los archivos PHP y los scripts de shell fallarían. El índice ya estaba en LF, así que el cambio no modifica ningún archivo versionado.

## R10. Versiones fijadas (FR-014)

| Pieza | Fijada en | Versión |
|---|---|---|
| PHP | `composer.json` (`php: ^8.4`) e imagen | 8.4.28 |
| Laravel | `composer.json` (`laravel/framework: ^13.0`) y `composer.lock` | 13.45.0 |
| `mongodb/laravel-mongodb` | `composer.json` (`^5.12`) y `composer.lock` | 5.12.2 |
| Extensión `mongodb` | `Dockerfile` (`mongodb-^2`) | 2.5.10 |
| MongoDB | `docker-compose.yml` | 8.0.38 |
| Pest, Larastan, Pint | `composer.json` y `composer.lock` | 5.4.0, 3.16.0, 1.32.3 |
| Imagen base | `Dockerfile` | `serversideup/php:8.4-fpm-nginx-trixie-v5.2.4` |

## R11. Idioma y zona horaria

- **Decisión**: `APP_LOCALE=es` y zona horaria `America/Guayaquil` para mostrar fechas; MongoDB guarda las fechas en UTC, como siempre.
- **Por qué**: la interfaz es en español (constitución, principio VI) y el equipo y la defensa están en Ecuador.
