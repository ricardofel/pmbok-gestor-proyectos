# Modelo de datos: Infraestructura local con Docker Compose

Esta spec no guarda datos de la aplicación. Su «modelo» son los servicios del entorno y dónde guarda cada uno su estado.

## Servicios

| Servicio | Nodo (`docs/arquitectura.json`) | Componente | Puerto del contenedor | Puerto del equipo (variable, por defecto) |
|---|---|---|---|---|
| `app` (001) | `app-local` | varios | 8080 | `APP_PORT`, 8000 |
| `mongodb` (001) | `mongo-local` | `mongodb` | 27017 | `MONGODB_PORT`, 27017 |
| `sonarqube` | `sonar-local` | `sonarqube-c` | 9000 | `SONARQUBE_PORT`, 9000 |
| `prometheus` | `prom-local` | `prometheus-c` | 9090 | `PROMETHEUS_PORT`, 9090 |
| `grafana` | `graf-local` | `grafana-c` | 3000 | `GRAFANA_PORT`, 3000 |
| `mailpit` | `mail-local` | `mailpit-c` | 8025 (web), 1025 (SMTP) | `MAILPIT_WEB_PORT`, 8025; `MAILPIT_SMTP_PORT`, 1025 |

Todos los puertos se publican solo en `127.0.0.1`.

## Volúmenes

| Volumen | Servicio | Ruta en el contenedor | Qué conserva |
|---|---|---|---|
| `sonarqube-datos` | `sonarqube` | `/opt/sonarqube/data` | Base de datos integrada (usuarios, tokens, proyectos, análisis) e índices |
| `sonarqube-extensiones` | `sonarqube` | `/opt/sonarqube/extensions` | Complementos |
| `sonarqube-registros` | `sonarqube` | `/opt/sonarqube/logs` | Registros |
| `prometheus-datos` | `prometheus` | `/prometheus` | Series temporales (retención 15 días) |
| `grafana-datos` | `grafana` | `/var/lib/grafana` | Usuarios, preferencias y lo creado a mano |
| `mailpit-datos` | `mailpit` | `/data` | Correos recibidos |

`docker compose down` los conserva; `docker compose down -v` los borra y cada servicio vuelve a su estado inicial (Grafana recupera la fuente de datos y la carpeta desde el repositorio).

## Configuración versionada

| Archivo | Montado en | Lo usa |
|---|---|---|
| `docker/prometheus/prometheus.yml` | `prometheus:/etc/prometheus/prometheus.yml` | objetivos de recolección |
| `docker/grafana/provisioning/` | `grafana:/etc/grafana/provisioning` | fuente de datos y proveedor de paneles |
| `docker/grafana/dashboards/` | `grafana:/var/lib/grafana/dashboards` | paneles versionados (011) |

Todo se monta en solo lectura.
