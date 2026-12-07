# Investigación: Infraestructura local con Docker Compose (spec 015)

Decisiones técnicas de la spec 015. Las etiquetas de imagen se comprobaron el 2026-12-07 en Docker Hub y descargándolas; el comportamiento, arrancando el entorno.

## R1. Imágenes y versiones

- **Decisión**:

  | Servicio | Imagen |
  |---|---|
  | `sonarqube` | `sonarqube:26.12.0.136340-community` |
  | `prometheus` | `prom/prometheus:v3.16.0` |
  | `grafana` | `grafana/grafana:13.3.2` |
  | `mailpit` | `axllent/mailpit:v1.34.1` |

- **Por qué**: son las últimas versiones estables publicadas a la fecha. `docs/arquitectura.json` no fija versiones y `plan.md` (sección 12.1) solo fija PHP, Laravel y MongoDB. Se usa la etiqueta completa (no `community`, `v3`, `13.3` ni `v1`), que no cambia sola (FR-009). SonarQube Community es la edición gratuita que pide ADR-008 para el CI; usar la misma en local evita diferencias en el Quality Gate. `grafana/grafana` es la imagen OSS, sin licencia.
- **Alternativas descartadas**: Prometheus `v3.17.0-rc.0` (candidata, no estable); SonarQube LTA `2026.1` (es de las ediciones comerciales; Community solo publica la serie `26.x`); variantes `-distroless` o `-slim` (no traen `wget` ni intérprete para la comprobación de salud).

## R2. Puertos

- **Decisión**: SonarQube 9000, Grafana 3000 y Prometheus 9090, los por defecto de S-02; Mailpit 1025 (SMTP, S-02) y 8025 (web, su valor por defecto). Todos publicados solo en `127.0.0.1` y configurables con `SONARQUBE_PORT`, `GRAFANA_PORT`, `PROMETHEUS_PORT`, `MAILPIT_WEB_PORT` y `MAILPIT_SMTP_PORT`, como `APP_PORT` en la 001.
- **Por qué**: la ficha fija 9000 y 3000; Prometheus se publica para comprobar sus objetivos desde el navegador (criterio de aceptación). `127.0.0.1` porque las credenciales son las de fábrica.
- **Alternativas descartadas**: no publicar Prometheus ni el SMTP (habría que entrar en los contenedores para verificar).

## R3. SonarQube en Docker Desktop con WSL2 (`vm.max_map_count`)

- **Decisión**: `SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true` en el entorno local. El README explica cómo subir el límite si alguien prefiere dejar las comprobaciones activas: en Windows, `wsl -d docker-desktop -u root sysctl -w vm.max_map_count=524288` (se pierde al reiniciar WSL) o `kernelCommandLine = sysctl.vm.max_map_count=524288` en `%UserProfile%\.wslconfig`; en Linux, `sysctl -w vm.max_map_count=524288` y la línea en `/etc/sysctl.conf`.
- **Por qué**: el Elasticsearch integrado exige `vm.max_map_count ≥ 524288` y Docker Desktop con WSL2 trae 262144, así que SonarQube se detendría al arrancar en los equipos del equipo. Desactivar las comprobaciones es lo que la documentación de la imagen indica para un nodo de desarrollo; no afecta a los análisis. Así el criterio «sin pasos manuales» se cumple en Windows, macOS y Linux.
- **Alternativas descartadas**: exigir el ajuste del sistema a cada persona (paso manual que se olvida y se pierde al reiniciar WSL); un contenedor `init` privilegiado que ajuste el `sysctl` (necesita privilegios sobre el núcleo compartido de Docker Desktop).

## R4. Base de datos de SonarQube

- **Decisión**: la base de datos integrada (H2) en el volumen `sonarqube-datos`.
- **Por qué**: es un servidor de desarrollo de un solo usuario y el del CI es efímero (ADR-008). Añadir PostgreSQL sería un contenedor más que la arquitectura no tiene (`C-7`). SonarQube avisa en su interfaz de que H2 no es para producción; es lo esperado.
- **Alternativas descartadas**: PostgreSQL en el Compose.

## R5. Arranque sin internet

- **Decisión**: Grafana con `GF_PLUGINS_PREINSTALL_DISABLED=true`, `GF_ANALYTICS_REPORTING_ENABLED=false`, `GF_ANALYTICS_CHECK_FOR_UPDATES=false`, `GF_ANALYTICS_CHECK_FOR_PLUGIN_UPDATES=false` y `GF_NEWS_NEWS_FEED_ENABLED=false`. SonarQube con `SONAR_TELEMETRY_ENABLE=false`. Para la primera descarga: `docker compose pull --ignore-buildable` y `docker compose build`.
- **Por qué**: desde Grafana 12, el servidor intenta instalar complementos preinstalados al arrancar y, sin red, lo registra como error y tarda más. El resto son llamadas salientes innecesarias en la demo (constitución: «la demo no depende de internet»). `--ignore-buildable` porque la imagen `app` se construye y no existe en ningún registro.
- **Alternativas descartadas**: no hacer nada (el arranque funciona, pero con errores en los registros y esperas sin red).

## R6. Aprovisionamiento de Grafana

- **Decisión**: `docker/grafana/provisioning/datasources/prometheus.yml` crea la fuente `Prometheus` (`uid: prometheus`, `isDefault: true`, `editable: false`, `url: http://prometheus:9090`). `docker/grafana/provisioning/dashboards/pmbok.yml` declara un proveedor de archivos que lee `/var/lib/grafana/dashboards` (montado desde `docker/grafana/dashboards/`), carpeta «PMBOK» (uid `pmbok`), recarga cada 30 s y sin edición desde la interfaz (`allowUiUpdates: false`).
- **Por qué**: es el mecanismo oficial de Grafana para configuración como código; el `uid` fijo permite que el panel de 011 se refiera a la fuente sin depender de un id generado. Que la fuente no sea editable hace que el repositorio sea la única verdad (escenario 2.4).
- **Alternativas descartadas**: configurar por API con un script al arrancar (un contenedor más y un paso que puede fallar).

## R7. Prometheus

- **Decisión**: `docker/prometheus/prometheus.yml` con `scrape_interval: 15s` y dos trabajos: `prometheus` (`localhost:9090`) y `app` (`app:8080`, `metrics_path: /metrics`). Opciones: retención de 15 días y `--web.enable-lifecycle` para recargar sin reiniciar.
- **Por qué**: `/metrics` es la ruta por defecto de Prometheus y la que usan los exportadores de PHP con APCu (`S-12`); 011 puede cambiarla en el mismo archivo. `app:8080` es el puerto interno de Nginx de la 001 (research R1 de la 001). Hasta 011 la app responde 404 en `/metrics` y el objetivo aparece caído, que es lo que pide la ficha.
- **Alternativas descartadas**: no declarar todavía el objetivo `app` (la ficha pide verlo en rojo).

## R8. Mailpit y el correo de la aplicación

- **Decisión**: servicio `mailpit` con almacenamiento en `/data/mailpit.db` (volumen `mailpit-datos`, `MP_DATABASE`), máximo 500 mensajes (`MP_MAX_MESSAGES`) y SMTP sin autenticación (`MP_SMTP_AUTH_ACCEPT_ANY`, `MP_SMTP_AUTH_ALLOW_INSECURE`). En `.env.example`, `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`. Las pruebas siguen con `MAIL_MAILER=array` (`phpunit.xml`).
- **Por qué**: decisión D3 y enlace app → mailpit «SMTP :1025» del despliegue local. Dejar la aplicación ya apuntando a Mailpit ahorra a 002 tocar la configuración del entorno.
- **Nota**: el `.env` de quien ya arrancó la 001 no cambia solo; el README indica copiar las cuatro líneas de correo.

## R9. Comprobaciones de salud y dependencias

- **Decisión**:

  | Servicio | Prueba | Arranque |
  |---|---|---|
  | `sonarqube` | `curl -fsS http://localhost:9000/api/system/status` (la imagen, Ubuntu, no trae `wget`) contiene `"UP"` | `start_period: 5m` |
  | `prometheus` | `wget -qO- http://localhost:9090/-/ready` | 30 s |
  | `grafana` | `wget -qO- http://localhost:3000/api/health` | 60 s |
  | `mailpit` | `/mailpit readyz` | 10 s |

  `grafana` espera a `prometheus` sano (`depends_on`). `prometheus` no espera a `app`: el objetivo caído no debe impedir arrancar.
- **Por qué**: que `docker compose ps` distinga «arrancando», «sano» y «no sano» (FR-002), y que `docker compose up -d --wait` sirva para esperar a todo.
- **Comprobado**: ver la tabla de herramientas disponibles en cada imagen en `tasks.md` (T002).

## R10. Memoria

- **Decisión**: el README recomienda al menos 6 GB de memoria para Docker Desktop (Configuración → Recursos, o `memory=6GB` en `.wslconfig`).
- **Por qué**: SonarQube usa unos 2 GB (servidor web, motor de cálculo y Elasticsearch); con la app, MongoDB, Grafana y Prometheus el total ronda los 3,5 GB. Con menos, el núcleo mata a Elasticsearch y SonarQube se reinicia en bucle.
