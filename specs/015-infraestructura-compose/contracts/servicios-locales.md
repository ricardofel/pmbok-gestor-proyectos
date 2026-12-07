# Contrato: servicios locales de infraestructura

Lo que la spec 015 garantiza a las specs que la usan (011, 016, 019 y 002). Cambiar algo de esta tabla rompe a esas specs: hazlo solo con su acuerdo.

## Servicios, direcciones y puertos

Dentro del entorno los servicios se llaman por su nombre en la red por defecto de Compose (`pmbok-gestor-proyectos_default`). Desde el equipo, solo en `127.0.0.1`.

| Servicio | Imagen | Dentro del entorno | Desde el equipo (variable) | Salud |
|---|---|---|---|---|
| `sonarqube` | `sonarqube:26.12.0.136340-community` | `http://sonarqube:9000` | `http://localhost:9000` (`SONARQUBE_PORT`) | `GET /api/system/status` → `"status":"UP"` |
| `prometheus` | `prom/prometheus:v3.16.0` | `http://prometheus:9090` | `http://localhost:9090` (`PROMETHEUS_PORT`) | `GET /-/ready` → 200 |
| `grafana` | `grafana/grafana:13.3.2` | `http://grafana:3000` | `http://localhost:3000` (`GRAFANA_PORT`) | `GET /api/health` → `"database":"ok"` |
| `mailpit` | `axllent/mailpit:v1.34.1` | SMTP `mailpit:1025`, web `http://mailpit:8025` | web `http://localhost:8025` (`MAILPIT_WEB_PORT`), SMTP `localhost:1025` (`MAILPIT_SMTP_PORT`) | `GET /readyz` → 200 |

## Prometheus (011, 019)

- Configuración: `docker/prometheus/prometheus.yml`, montada en `/etc/prometheus/prometheus.yml`. Intervalo de recolección 15 s.
- Trabajos: `prometheus` (`localhost:9090`) y `app` (`app:8080`, ruta `/metrics`). 011 hace que `app` pase a verde exponiendo `/metrics`; si usa otra ruta, cambia `metrics_path` en el mismo archivo.
- Recarga sin reiniciar: `--web.enable-lifecycle` está activo, así que `curl -X POST http://localhost:9090/-/reload` relee el archivo.
- 019 añade `rule_files` y `alerting` en el mismo archivo, y el servicio `alertmanager` con su perfil.

## Grafana (011)

- Credenciales iniciales: `GRAFANA_ADMIN_USER` / `GRAFANA_ADMIN_PASSWORD` (por defecto `admin` / `admin`; solo cuentan en el primer arranque, luego se guardan en el volumen `grafana-datos`).
- Fuente de datos aprovisionada: nombre `Prometheus`, `uid: prometheus`, tipo `prometheus`, URL `http://prometheus:9090`, predeterminada y no editable desde la interfaz. Los paneles deben referirse a ella por `uid`.
- Paneles: todo JSON en `docker/grafana/dashboards/` aparece en la carpeta «PMBOK» (uid `pmbok`) en menos de 30 s, sin reiniciar.

## SonarQube (016)

- Edición Community, la misma que el SonarQube efímero del CI (ADR-008). 016 debería usar la misma etiqueta de imagen.
- Credenciales iniciales `admin` / `admin`; SonarQube obliga a cambiarlas en el primer acceso por la interfaz. El estado (usuarios, tokens, proyectos) se guarda en el volumen `sonarqube-datos`.
- Para analizar desde un contenedor del entorno: `-Dsonar.host.url=http://sonarqube:9000`; desde el equipo: `http://localhost:9000`.

## Mailpit (002, 019)

- La aplicación envía por SMTP a `mailpit:1025` sin autenticación ni TLS (`.env.example`: `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`).
- Alertmanager (019) usa el mismo destino: `smarthost: mailpit:1025`, `require_tls: false`.
- Bandeja: `http://localhost:8025`; API: `GET /api/v1/messages`.
