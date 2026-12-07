# Investigación: Observabilidad (spec 011)

Decisiones técnicas de la fase 0. Las versiones se comprobaron el 2026-12-07 en los repositorios oficiales (GitHub y Docker Hub).

## R1. Cliente de métricas en la aplicación

- **Decisión**: `promphp/prometheus_client_php` ^2.15 (2.15.1) con el adaptador `APCng` (APCu). En las pruebas, el adaptador `InMemory`. Si APCu no está activo (consola, `apc.enable_cli=0`, o el runner de CI sin la extensión), el proveedor usa `InMemory` y lo deja en el registro.
- **Por qué**: es el «cliente PHP de Prometheus» del componente `exportador-metricas` (ADR-009) y APCu es el almacenamiento compartido entre los procesos de PHP-FPM que fija `S-12`. La imagen de la app ya trae la extensión `apcu` (spec 001, `docker/app/Dockerfile`). APCu crea su memoria compartida en el proceso maestro de PHP-FPM antes de crear los procesos hijos, así que todos ven los mismos contadores. `APCng` es el adaptador recomendado por la librería; el antiguo `APC` es más lento al exponer.
- **Alternativas**: un exportador propio sobre `apcu_*` (más código propio para lo mismo); Redis (un contenedor más, que `C-7` obliga a justificar); el adaptador `APC` antiguo.

## R2. Qué se mide y cómo

- **Decisión**: un middleware global, el primero de la pila (`$middleware->prepend(...)`), mide con `hrtime()` el tiempo de `$next($request)` y registra dos histogramas:
  - `pmbok_http_duracion_segundos`, con las etiquetas `metodo`, `ruta` y `codigo`;
  - `pmbok_http_memoria_pico_bytes` (`memory_get_peak_usage()` al terminar la petición), con la etiqueta `ruta`.
  - `ruta` es el patrón de la ruta de Laravel (`/proyectos/{proyecto}`), `sin-ruta` si no hubo coincidencia (404) y nunca la dirección concreta. `metodo` solo admite los métodos HTTP estándar; cualquier otro se registra como `OTRO`.
- **Por qué**: las cuatro métricas de RQ-08 salen de ahí. El recuento de peticiones y de errores sale del `_count` del histograma de duración, la latencia p95 de sus cubos y la memoria de su propio histograma; no hace falta un contador aparte. Siendo el primero de la pila, el middleware cubre los demás middlewares, el enrutado, el controlador y la vista; queda fuera el arranque del framework (unos milisegundos, constante). Las excepciones ya llegan como respuesta 500, porque la pipeline de Laravel las convierte antes de volver al middleware. `memory_get_peak_usage()` es la memoria máxima que usó PHP durante la petición; PHP-FPM la reinicia en cada petición. En la verificación local se descartó `memory_get_peak_usage(true)`, la memoria reservada al sistema: va en bloques de 2 MiB y daba 2 MiB en todas las rutas, sin nada que comparar.
- **Cubos**: duración `0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10` s; memoria `0.5, 1, 1.5, 2, 2.5, 3, 4, 6, 8, 16, 32, 64, 128` MiB (una petición de la app usa entre 1 y 4 MiB).
- **Alternativas**: medir desde `LARAVEL_START` o `REQUEST_TIME_FLOAT` (incluye el arranque, pero en las pruebas el valor es el del proceso de Pest y no sirve); la memoria residente de cada proceso de PHP-FPM (series por PID que quedan huérfanas cuando el proceso se recicla); un contador de peticiones aparte (duplica `_count`).

## R3. Exposición y acceso

- **Decisión**: `GET /metrics` (la dirección que ya tiene `docker/prometheus/prometheus.yml` de la 015), con nombre `metricas`, sin los middlewares de sesión, cookies y CSRF, igual que `/estado`. Un controlador invocable comprueba la IP con `Symfony\Component\HttpFoundation\IpUtils::checkIp` contra `config('metricas.redes_permitidas')`. Por defecto son `127.0.0.0/8`, `::1`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16` y `fc00::/7`, configurables con `METRICAS_REDES_PERMITIDAS`. Fuera de esas redes, 404. Responde con `RenderTextFormat::MIME_TYPE`. El middleware de métricas no cuenta la ruta `metricas`.
- **Por qué**: Prometheus llega desde la red de contenedores y el equipo local a través del puerto publicado; las dos son redes privadas. La aplicación no confía en ningún proxy, así que `X-Forwarded-For` no puede falsear la IP. 404 en lugar de 403 para no anunciar que la dirección existe (FR-005).
- **Alternativas**: token en la cabecera (Prometheus lo admite, pero exige un secreto en local y en CI, FR-020); dejarlo abierto (expone el tráfico interno a cualquiera en el entorno objetivo).

## R4. Fallo seguro

- **Decisión**: el registro de métricas va en un `try/catch (Throwable)` que escribe un aviso en el registro de la aplicación y devuelve la respuesta intacta. Si falla la exposición, `/metrics` responde 503 y queda en el registro.
- **Por qué**: FR-008: la observabilidad no puede tumbar la aplicación.

## R5. Panel de Grafana

- **Decisión**: `docker/grafana/dashboards/rendimiento.json`, uid `pmbok-rendimiento`, título «Rendimiento de la aplicación», en la carpeta «PMBOK» que ya aprovisiona la 015 (fuente de datos uid `prometheus`). Son 4 gráficas en cuadrícula de 2×2, con media y máximo en la leyenda:
  - latencia p95: `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_duracion_segundos_bucket[$__rate_interval])))`;
  - tasa de errores en %: respuestas `5..` sobre el total, `or vector(0)` para que muestre 0 y no «sin datos»;
  - peticiones por segundo: `sum(rate(pmbok_http_duracion_segundos_count[$__rate_interval]))`;
  - memoria p95 por petición: `histogram_quantile` sobre `pmbok_http_memoria_pico_bytes_bucket`.
- **Por qué**: son las cuatro métricas de `P§7.4`; el mismo archivo sirve en local y en CI (RQ-10). `$__rate_interval` se adapta al intervalo de consulta de 15 s.

## R6. Prueba de carga

- **Decisión**: k6 2.4.0 (`grafana/k6:2.4.0`) como contenedor de un solo uso (`docker run --rm`) en la red del proyecto de Compose, no como servicio de `docker-compose.yml`. El guion es `docker/k6/carga.js`:
  - escenario `constant-vus` de 10 usuarios virtuales durante 60 s;
  - cada usuario inicia sesión en su primera iteración: pide el formulario, lee `_token` y lo envía;
  - en cada iteración recorre `/inicio`, `/proyectos`, la ficha y el CMI de un proyecto, `/cmi` y `/estado`, con 1 s de pausa;
  - un único umbral: los inicios de sesión deben salir todos bien. Si no se puede entrar, la carga no mide nada y k6 termina con error (FR-015). No hay umbrales de rendimiento (FR-016, `P-13`);
  - `handleSummary` escribe el resumen en JSON (`k6-resumen.json`) y un resumen breve por pantalla, sin bibliotecas remotas: la carga no depende de internet.
  - Lo lanza `.github/scripts/prueba-carga.sh`, igual en local que en CI (FR-021).
- **Por qué**: k6 es la herramienta del componente `prueba-carga` (`DE-07`). Como contenedor de un solo uso no añade un nodo al entorno local de `docs/arquitectura.json`; el nodo `k6-ci` del runner sí existe.
- **Alternativas**: un servicio `k6` con perfil en `docker-compose.yml` (cambiaría el diagrama del entorno local); `--summary-export` (desaconsejado desde k6 1.0).

## R7. Datos de la carga

- **Decisión**: `Database\Seeders\DatosDeCargaSeeder`, creado con los Services reales:
  - `GestionDeUsuarios::crearSuperadmin` para el usuario de la carga;
  - `GestionDeUsuarios::darDeAlta` para un gerente;
  - `Portafolio::registrar` para 5 proyectos.
  - Es idempotente (si el correo existe, no hace nada) y solo corre con `APP_ENV` `local`, `testing` o `ci` (`config('metricas.carga.entornos')`): con una contraseña conocida, mejor una lista de entornos permitidos que una de prohibidos.
  - Credenciales con `CARGA_CORREO` y `CARGA_CLAVE` y valores de desarrollo por defecto (`carga@pmbok.test`).
- **Por qué**: la carga necesita una sesión y proyectos que ver (FR-012). Los datos de demostración de la 013 aún no están en `main`; cuando lleguen, el guion puede usarlos. El límite de intentos de la 002 solo cuenta los intentos fallidos y un acceso correcto lo limpia, así que 10 inicios de sesión correctos no lo disparan.

## R8. Entorno temporal en CI

- **Decisión**: el mismo `docker-compose.yml` con un archivo `docker-compose.ci.yml` encima, bajo el proyecto `pmbok-ci`:
  - `app`: usa el `vendor/` que ya instaló el job (montaje del código sin el volumen `app-vendor`, `!override`), `APP_ENV=ci`, `APP_DEBUG=false`, `APP_URL=http://app:8080`, `MAIL_MAILER=log`, la imagen construida con el UID y el GID del runner y sin puerto publicado (`!reset`);
  - `mongodb`: sin puerto publicado (el contenedor de servicio de la 016 ya ocupa el 27017);
  - `prometheus` y `grafana`, en `127.0.0.1:19090` y `127.0.0.1:13000` (variables de la 015) para que los scripts del runner los consulten sin chocar con un entorno local en marcha;
  - un servicio nuevo `renderizador` (`grafana/grafana-image-renderer:v5.12.12`), y Grafana con `GF_RENDERING_SERVER_URL` y `GF_RENDERING_CALLBACK_URL`.
  - `.github/scripts/entorno-rendimiento.sh arrancar` hace `up -d --wait` (límite de 5 min), `php artisan optimize` y el seeder; `bajar` hace `down -v`.
  - Los pasos van en el mismo job `calidad` de la 016, después de SonarQube, y su límite sube de 20 a 30 minutos.
- **Por qué**: RQ-10 (el mismo Compose en local y en CI); sin una segunda instalación de Composer; el nombre del check que exigirá la protección de rama no cambia; el comentario y el informe siguen saliendo de un solo sitio. `APP_ENV=ci` (y no `production`) permite el seeder y mantiene `trustHosts` activo con el host `app`, que es el que usan k6 y Prometheus. Compose 2.24 o superior entiende `!override` y `!reset`; el runner y Docker Desktop lo cumplen.
- **Alternativas**:
  - un job paralelo de rendimiento más un job final de comentario: unos 4 minutos menos de reloj, pero reestructura el workflow y el comentario de la 016 y añade un check que también habría que exigir;
  - contenedores de servicio del job: no pueden construir la imagen de la app ni compartir la definición con local.

## R9. Cálculo de las métricas del periodo de la carga

- **Decisión**: `.github/scripts/rendimiento_ci.py medir`, solo con la biblioteca estándar:
  - espera a que Prometheus tenga una muestra de `up{job="app"}` posterior al fin de la carga (límite de 60 s);
  - hace consultas instantáneas (`/api/v1/query?time=`) al inicio y al fin de `ventana.json`;
  - con las diferencias de los contadores calcula las peticiones, los errores 5xx y su tasa, las peticiones por segundo (sobre la duración real de k6) y la latencia y la memoria p95. El p95 se interpola dentro del cubo igual que `histogram_quantile`;
  - compara el recuento con las peticiones que envió k6 (SC-002).
- **Por qué**: `increase()` y `rate()` extrapolan en ventanas cortas y no darían el recuento exacto que pide SC-002. Las cifras salen de Prometheus (FR-013) y la cuenta es una función pura que se prueba con `unittest` (como en la 016).

## R10. Captura del panel

- **Decisión**: la API de render de Grafana (`/render/d/pmbok-rendimiento/rendimiento?from=…&to=…&width=1600&height=900&tz=UTC&kiosk`), con autenticación básica y las credenciales de desarrollo del entorno temporal. Hasta 3 intentos con 60 s de límite cada uno. Grafana 13 no arranca el servicio de capturas con el token por defecto del renderizador, así que `entorno-rendimiento.sh` genera uno aleatorio en cada ejecución (`RENDERIZADOR_TOKEN` → `GF_RENDERING_RENDERER_TOKEN` en Grafana y `AUTH_TOKEN` en el renderizador); solo circula por la red interna del proyecto. La imagen se guarda en `coverage/rendimiento/panel-rendimiento.png` y se adjunta como artefacto propio (`panel-rendimiento`), cuya URL llega al comentario.
- **Por qué**: `DE-16` fija el renderizador de imágenes de Grafana. Un artefacto aparte da un enlace directo a la captura.
- **Alternativas**: instantáneas públicas de Grafana (servicio externo, `DE-05`); un navegador automatizado (más pesado y frágil).

## R11. Comentario del PR

- **Decisión**: `informe_ci.py generar` lee `coverage/informe/rendimiento.json` si existe y añade:
  - un paso «Rendimiento (entorno, carga y métricas)» a la tabla, a partir de `PASO_ENTORNO`, `PASO_CARGA` y `PASO_METRICAS`;
  - una sección «Rendimiento» con las 4 métricas, la duración, los usuarios y el recuento comparado con k6;
  - el marcador `{{ENLACE_CAPTURA}}`, que `comentar` sustituye con `ENLACE_CAPTURA`.
  - Si algo falló, la sección lo dice. La marca del comentario no cambia (`<!-- ci-016:comentario -->`): sigue habiendo un solo comentario.
- **Por qué**: FR-017 y la decisión de la 016 de un solo comentario por PR.

## R12. Intervalo de consulta de Prometheus

- **Decisión**: se mantienen los 15 s de la 015, en local y en CI.
- **Por qué**: el cálculo de R9 usa contadores, no tasas, así que el intervalo solo añade hasta 15 s de espera al final. Un archivo de configuración distinto para CI rompería RQ-10.

## R13. Seguridad y cardinalidad

- **Decisión**: las etiquetas solo toman valores de conjuntos cerrados: los patrones de ruta definidos en `routes/web.php`, `sin-ruta`, los métodos estándar u `OTRO`, y los códigos HTTP. Ningún identificador, correo ni dirección concreta. Las credenciales de Grafana y de la carga del entorno temporal son de desarrollo y no salen del runner.
- **Por qué**: FR-006 y FR-020; sin esto, una petición con un método o una ruta inventados crearía series nuevas en la memoria compartida.
