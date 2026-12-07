# Contrato: comandos de desarrollo

Comandos que la spec 001 garantiza y que usan las demás specs y el CI (016). Se ejecutan desde la raíz del repositorio. El único requisito en el equipo es Docker (con Compose) y git.

| Para qué | Comando | Resultado esperado |
|---|---|---|
| Arrancar (FR-001) | `docker compose up -d` | `app` y `mongodb` en marcha; en un clon limpio crea `.env`, instala dependencias y genera la clave |
| Ver el estado de los servicios | `docker compose ps` | `app` y `mongodb` en estado `running` (`healthy`) |
| Detener | `docker compose down` | servicios detenidos; los datos de MongoDB se conservan en el volumen `mongodb-datos` |
| Borrar también los datos | `docker compose down -v` | elimina el volumen de MongoDB |
| Comprobar el formato | `docker compose exec app vendor/bin/pint --test` | código 0 sin cambios pendientes; distinto de 0 si hay archivos mal formateados |
| Corregir el formato | `docker compose exec app vendor/bin/pint` | reescribe los archivos |
| Análisis estático | `docker compose exec app vendor/bin/phpstan analyse` | código 0 sin errores (Larastan, nivel 6, `phpstan.neon`) |
| Pruebas | `docker compose exec app vendor/bin/pest` | código 0 con todas las pruebas en verde; usa la base de datos `pmbok_test` |
| Pruebas con cobertura | `docker compose exec app vendor/bin/pest --coverage` | informe de cobertura (PCOV) |

Variables que se pueden cambiar en `.env` (en un clon limpio, créalo antes con `cp .env.example .env`):

| Variable | Por defecto | Uso |
|---|---|---|
| `APP_PORT` | `8000` | puerto del equipo (solo `127.0.0.1`) donde se publica la aplicación |
| `MONGODB_PORT` | `27017` | puerto del equipo (solo `127.0.0.1`) donde se publica MongoDB |
| `USER_ID`, `GROUP_ID` | `1000` | en Linux, UID y GID del usuario del equipo, para los permisos del código montado; tras cambiarlos, `docker compose up -d --build`. Si no coinciden, `app` se detiene con un mensaje que lo explica |

`GET /estado` no abre sesión ni fija cookies, así que se puede consultar cada pocos segundos desde comprobaciones automáticas.
