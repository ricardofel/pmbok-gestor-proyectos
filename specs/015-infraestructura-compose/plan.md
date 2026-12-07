# Plan de implementación: Infraestructura local con Docker Compose

**Rama**: `feat/015-infraestructura-compose` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/015-infraestructura-compose/spec.md` y ficha 015 de `plan.md` (sección 7.2).

## Resumen

Se amplía el `docker-compose.yml` de la spec 001 con cuatro servicios: `sonarqube` (:9000), `prometheus` (:9090), `grafana` (:3000) y `mailpit` (:8025 web, :1025 SMTP), todos con imagen de versión fija, comprobación de salud, puertos solo en `127.0.0.1` y configurables, y volúmenes para el estado. La configuración vive en `docker/`: `docker/prometheus/prometheus.yml` (objetivos `app` y `prometheus`) y el aprovisionamiento de Grafana (fuente de datos Prometheus predeterminada y carpeta «PMBOK» de paneles). Grafana arranca sin internet (sin complementos preinstalados ni comprobación de actualizaciones). La aplicación apunta su correo a Mailpit en `.env.example`. Las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: YAML de Docker Compose y de configuración de Prometheus y Grafana; sin código PHP nuevo

**Dependencias principales**: `sonarqube:26.12.0.136340-community`, `prom/prometheus:v3.16.0`, `grafana/grafana:13.3.2`, `axllent/mailpit:v1.34.1` (research R1)

**Almacenamiento**: volúmenes de Docker `sonarqube-datos`, `sonarqube-extensiones`, `sonarqube-registros`, `prometheus-datos`, `grafana-datos` y `mailpit-datos`

**Pruebas**: comprobaciones de aceptación por HTTP contra las API de cada servicio ([quickstart.md](quickstart.md)); se ejecutan antes de los cambios (fallan) y después (pasan)

**Plataforma**: Docker Compose (Docker Desktop con WSL2 en Windows, macOS, Linux)

**Tipo de proyecto**: infraestructura de desarrollo de la aplicación web

**Objetivos de rendimiento**: todos los servicios sanos en menos de 5 minutos con las imágenes descargadas (SonarQube es el más lento, de 1 a 3 minutos)

**Restricciones**: sin internet tras la primera descarga; sin `latest`; puertos solo locales; memoria recomendada para Docker de al menos 6 GB (SonarQube pide unos 2 GB)

**Escala/alcance**: 4 servicios nuevos, 2 archivos de configuración de Grafana, 1 de Prometheus

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | No toca el dominio. | No aplica |
| II. Aislamiento y mínimo privilegio | Puertos publicados solo en `127.0.0.1`; credenciales iniciales de desarrollo configurables, sin secretos reales en el repositorio. | Cumple |
| III. Trazabilidad | Sin acciones que auditar. | No aplica |
| IV. Test-first | Sin código PHP. Las comprobaciones de aceptación ([quickstart.md](quickstart.md)) se escriben y se ejecutan antes de cambiar el Compose (fallan) y después (pasan). | Cumple |
| V. Calidad continua | Deja el SonarQube local igual que el del CI (misma edición Community) y Prometheus y Grafana listos para 011. El workflow es de 016. | Cumple |
| VI. Usabilidad y presentación | Sin vistas. La demo no depende de internet (R5). | Cumple |
| VII. MVC simple | Solo los servicios que ya tiene la arquitectura (`sonar-local`, `prom-local`, `graf-local`, `mail-local`, decisión D3). Ningún servicio sin justificar. | Cumple |
| VIII. Specs pequeñas | Infraestructura demostrable con un comando; sin panel de la app (011) ni alertas (019). | Cumple |
| Restricciones técnicas | El entorno levanta app, MongoDB, SonarQube, Prometheus, Grafana y Mailpit; Alertmanager, con su perfil, llega con 019. Todo gratuito. | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/015-infraestructura-compose/
├── spec.md
├── plan.md              # este archivo
├── research.md          # decisiones técnicas (fase 0)
├── data-model.md        # fase 1: servicios, puertos y volúmenes
├── quickstart.md        # fase 1: cómo validar la spec
├── contracts/
│   └── servicios-locales.md   # direcciones, puertos y API que usan 011, 016 y 019
├── checklists/
│   └── requirements.md
└── tasks.md             # /speckit-tasks
```

### Código fuente (raíz del repositorio)

```text
docker-compose.yml                        # + sonarqube, prometheus, grafana, mailpit y sus volúmenes
docker/
├── prometheus/
│   └── prometheus.yml                    # objetivos app y prometheus
└── grafana/
    ├── provisioning/
    │   ├── datasources/prometheus.yml    # fuente de datos predeterminada
    │   └── dashboards/pmbok.yml          # proveedor: carpeta «PMBOK»
    └── dashboards/
        └── .gitkeep                      # aquí pone 011 el panel versionado
.env.example                              # puertos nuevos, credenciales de Grafana y correo a Mailpit
README.md                                 # sección «Infraestructura»
```

**Decisión de estructura**: la configuración va en `docker/<servicio>/`, como `docker/app/` de la spec 001. Los paneles versionados van en `docker/grafana/dashboards/`, separados del aprovisionamiento, para que 011 solo añada un JSON.

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
