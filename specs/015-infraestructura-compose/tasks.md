---
description: "Tareas de la spec 015: infraestructura local con Docker Compose"
---

# Tareas: Infraestructura local con Docker Compose

**Entrada**: documentos de diseño de `specs/015-infraestructura-compose/`

**Requisitos previos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Pruebas**: esta spec no tiene código PHP. Sus pruebas son las comprobaciones de aceptación de [quickstart.md](quickstart.md): se ejecutan antes de los cambios (deben fallar) y después (deben pasar), como pide el principio IV.

**Organización**: por historia de usuario de la spec.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (otro archivo, sin dependencias pendientes)
- **[Historia]**: US1 a US4 de `spec.md`

---

## Fase 1: Preparación

- [x] T001 Ejecutar las comprobaciones de [quickstart.md](quickstart.md) (secciones 2 a 6) con el Compose de la 001 y ver que fallan (rojo)
- [x] T002 Descargar las imágenes de research R1 y comprobar en cada una la herramienta de la comprobación de salud (research R9) y las variables de entorno de research R3, R5 y R8

---

## Fase 2: Base común

- [x] T003 Añadir a `.env.example` las variables `SONARQUBE_PORT`, `PROMETHEUS_PORT`, `GRAFANA_PORT`, `MAILPIT_WEB_PORT`, `MAILPIT_SMTP_PORT`, `GRAFANA_ADMIN_USER` y `GRAFANA_ADMIN_PASSWORD` (research R2; FR-004, FR-012)

---

## Fase 3: Historia 1 - Toda la infraestructura con un solo comando (P1) 🎯 MVP

- [x] T004 [US1] Añadir el servicio `sonarqube` a `docker-compose.yml`: imagen fija, `127.0.0.1:${SONARQUBE_PORT:-9000}:9000`, volúmenes `sonarqube-datos`, `sonarqube-extensiones` y `sonarqube-registros`, `SONAR_ES_BOOTSTRAP_CHECKS_DISABLE`, telemetría desactivada, comprobación de salud (research R1, R3, R4, R9)
- [x] T005 [US1] Añadir el servicio `prometheus` a `docker-compose.yml`: imagen fija, `127.0.0.1:${PROMETHEUS_PORT:-9090}:9090`, volumen `prometheus-datos`, configuración montada en solo lectura, retención y `--web.enable-lifecycle`, comprobación de salud (research R7, R9)
- [x] T006 [US1] Añadir el servicio `grafana` a `docker-compose.yml`: imagen fija, `127.0.0.1:${GRAFANA_PORT:-3000}:3000`, volumen `grafana-datos`, aprovisionamiento y paneles montados en solo lectura, variables sin internet, espera a `prometheus` sano, comprobación de salud (research R5, R6, R9)
- [x] T007 [US1] Añadir el servicio `mailpit` a `docker-compose.yml`: imagen fija, `127.0.0.1:${MAILPIT_WEB_PORT:-8025}:8025` y `127.0.0.1:${MAILPIT_SMTP_PORT:-1025}:1025`, volumen `mailpit-datos`, comprobación de salud (research R8, R9)
- [x] T008 [US1] Comprobar `docker compose config --images` (sin `latest`) y `docker compose up -d --wait`: los 6 servicios sanos (quickstart 1 y 7)

## Fase 4: Historia 2 - Grafana conectado a Prometheus (P1)

- [x] T009 [P] [US2] Crear `docker/prometheus/prometheus.yml` con los trabajos `prometheus` y `app` (research R7)
- [x] T010 [P] [US2] Crear `docker/grafana/provisioning/datasources/prometheus.yml` (research R6)
- [x] T011 [P] [US2] Crear `docker/grafana/provisioning/dashboards/pmbok.yml` y `docker/grafana/dashboards/.gitkeep` (research R6)
- [x] T012 [US2] Comprobar quickstart 2 y 3: fuente de datos sana y carpeta «PMBOK»; objetivo `app` caído y `prometheus` en marcha

## Fase 5: Historia 3 - SonarQube con estado persistente (P1)

- [x] T013 [US3] Comprobar quickstart 4 y 5: SonarQube `UP`; un grupo de SonarQube y una carpeta de Grafana sobreviven a `down` y `up`

## Fase 6: Historia 4 - Correo y alertas simulados (P2)

- [x] T014 [US4] Apuntar el correo de `.env.example` a Mailpit: `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025` (research R8; FR-011)
- [x] T015 [US4] Comprobar quickstart 6: un correo de prueba llega a la bandeja de Mailpit

## Fase 7: Documentación y cierre

- [x] T016 Añadir al `README.md` la sección «Infraestructura»: servicios y direcciones, credenciales iniciales, tiempo de arranque de SonarQube, memoria recomendada, `vm.max_map_count` en WSL2 y Linux, arranque sin internet y variables de puerto (FR-013; research R3, R5, R10)
- [x] T017 Actualizar el comentario de cabecera de `docker-compose.yml` y la nota «015 añade el resto»
- [x] T018 Ejecutar todo [quickstart.md](quickstart.md) en verde y terminar con `docker compose down` (sin `-v`)

## Resultado de la verificación (2026-12-07)

- Primer arranque: 6 servicios sanos en 3 min 39 s (incluye la instalación de Composer de `app`); arranques siguientes, unos 50 s.
- Grafana: 1 fuente de datos `Prometheus` (`uid: prometheus`, predeterminada, solo lectura), prueba de conexión «OK»; carpeta «PMBOK» creada aunque aún no haya paneles.
- Prometheus: `prometheus` arriba; `app` abajo («connection refused» en `app:8080/metrics`), lo esperado hasta 011.
- SonarQube 26.12.0.136340 `UP`. Un grupo de SonarQube y una carpeta de Grafana sobrevivieron a `down` y `up`.
- Mailpit: correo de prueba recibido. `docker compose config --images`: ninguna `latest`.
- Ajuste encontrado en T002: la imagen de SonarQube (Ubuntu) no trae `wget`; su comprobación de salud usa `curl`.
- Sin internet: no se probó desconectando la red; las imágenes quedan locales, `up` no descarga nada y Grafana registra `GF_PLUGINS_PREINSTALL_DISABLED=true`.

## Dependencias

- T001 y T002 antes de todo. T003 antes de la fase 3.
- T009 a T011 antes de T008 y T012 (los montajes deben existir).
- T016 y T017 al final; T018 cierra.
