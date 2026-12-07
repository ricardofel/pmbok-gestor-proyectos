# Tareas: Observabilidad: métricas, Prometheus y Grafana en local y en CI (spec 011)

**Entrada**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md).

**Pruebas**: primero las pruebas y después el código (constitución, principio IV): Pest para la app y `unittest` para los scripts de CI, como en la 016. Cada tarea de pruebas debe fallar antes de su implementación.

Formato: `[ID] [P?] [Historia] Descripción`. `[P]`: puede hacerse en paralelo (archivos distintos, sin dependencias pendientes).

## Phase 1: Setup

- [x] T001 Añadir `promphp/prometheus_client_php:^2.15` con `docker compose exec app composer require` (actualiza `composer.json` y `composer.lock`; research R1)
- [x] T002 [P] Crear `config/metricas.php` (data-model.md, «Configuración»: `almacen`, `redes_permitidas`, `espacio`, `cubos_duracion`, `cubos_memoria`); poner `METRICAS_ALMACEN=memoria` en `phpunit.xml` y las variables `METRICAS_*` y `CARGA_*` comentadas en `.env.example`

## Phase 2: Foundational

- [x] T003 Pruebas del servicio en `tests/Unit/MetricasTest.php`. Deben fallar.
  - `registrarPeticion` crea `pmbok_http_duracion_segundos` con `metodo`, `ruta` y `codigo` y `pmbok_http_memoria_pico_bytes` con `ruta` (data-model.md, «Métricas de la aplicación»);
  - normalización de las etiquetas: un método fuera de la lista pasa a `OTRO`, una ruta nula a `sin-ruta` y el patrón lleva barra inicial;
  - cubos desde la configuración;
  - `exponer` devuelve el formato de texto;
  - el proveedor usa `InMemory` si `almacen=memoria` o si APCu no está activo (research R1).
- [x] T004 Implementar `app/Services/Metricas.php` y registrar `Prometheus\CollectorRegistry` en `app/Providers/AppServiceProvider.php`: `APCng` si `almacen=apcu` y APCu está activo; si no, `InMemory` con un aviso en el registro (research R1, R2, R13)

**Checkpoint**: `vendor/bin/pest tests/Unit/MetricasTest.php` en verde.

## Phase 3: User Story 1 - Métricas de la aplicación en el panel local (P1) 🎯 MVP

**Objetivo**: con `docker compose up -d` y una carga local, el panel de Grafana muestra las 4 métricas.

**Prueba independiente**: quickstart.md, pasos 2 y 3.

- [x] T005 [P] [US1] Pruebas del registro en `tests/Feature/Metricas/RegistroDeMetricasTest.php`. Deben fallar.
  - `GET /estado` queda como `metodo=GET`, `ruta=/estado` y `codigo=200`;
  - la ficha de un proyecto queda con el patrón `/proyectos/{proyecto}`, sin el id;
  - una dirección inexistente queda como `sin-ruta` y `404`;
  - con MongoDB caído, `/estado` queda como `503`;
  - `/metrics` no se cuenta;
  - si el almacén lanza una excepción, la petición responde igual y queda un aviso en el registro (`Log::spy`).
- [x] T006 [P] [US1] Pruebas de la exposición en `tests/Feature/Metricas/ExposicionDeMetricasTest.php` (contracts/metricas-http.md). Deben fallar.
  - 200 con `text/plain; version=0.0.4` desde `127.0.0.1` y desde `172.18.0.5`;
  - 404 desde `8.8.8.8`;
  - redes configurables con `config('metricas.redes_permitidas')`;
  - no deja cookie de sesión;
  - tras visitar un proyecto, el cuerpo no contiene su id ni el correo del usuario;
  - 503 si falla el almacén.
- [x] T007 [US1] Middleware `app/Http/Middleware/RegistrarMetricas.php`, el primero de la pila global (`$middleware->prepend(...)` en `bootstrap/app.php`). Mide `$next` con `hrtime`, registra con `Metricas::registrarPeticion` dentro de `try/catch` y no cuenta la ruta `metricas` (research R2 y R4)
- [x] T008 [US1] `app/Http/Controllers/MetricasController.php` (invocable, IP con `IpUtils::checkIp`, 404 fuera, 503 si falla) y la ruta `GET /metrics` con nombre `metricas` en `routes/web.php`, sin los middlewares de sesión, cookies y CSRF, como `/estado` (research R3)
- [x] T009 [P] [US1] Panel `docker/grafana/dashboards/rendimiento.json` (uid `pmbok-rendimiento`, 4 gráficas y sus consultas según contracts/panel-rendimiento.md); borrar `docker/grafana/dashboards/.gitkeep`
- [x] T010 [P] [US1] Pruebas del seeder en `tests/Feature/Metricas/DatosDeCargaTest.php` (data-model.md, «Datos de la carga»). Deben fallar.
  - crea el Superadmin de la carga, el gerente y 5 proyectos con los Services;
  - es idempotente;
  - se niega con `APP_ENV=production`;
  - usa `CARGA_CORREO` y `CARGA_CLAVE`.
- [x] T011 [US1] `database/seeders/DatosDeCargaSeeder.php` con `GestionDeUsuarios` y `Portafolio` (research R7)
- [x] T012 [P] [US1] Guion `docker/k6/carga.js` (contracts/carga-y-medicion.md, «docker/k6/carga.js»):
  - escenario `constant-vus`;
  - inicio de sesión con `_token` en la primera iteración;
  - recorrido de 6 páginas;
  - umbral solo en `checks{paso:inicio_sesion}`;
  - `handleSummary` a `/resultados/k6-resumen.json` (research R6).
- [x] T013 [US1] `.github/scripts/prueba-carga.sh` (contracts/carga-y-medicion.md): seeder en el contenedor `app` de `PROYECTO_COMPOSE`, `ventana.json` con `inicio` y `fin`, y `docker run grafana/k6:2.4.0` en la red del proyecto con `--user` del equipo
- [x] T014 [US1] Verificar en local (quickstart.md, pasos 2 y 3):
  - el objetivo `app` aparece UP en Prometheus;
  - 404 desde fuera;
  - la carga termina en menos de 2 min;
  - el panel muestra las 4 métricas en menos de 1 min (SC-001);
  - el recuento de Prometheus coincide con `http_reqs` de k6 con una diferencia de como mucho el 1 % (SC-002).

**Checkpoint**: la Historia 1 se puede demostrar sola (MVP de la spec).

## Phase 4: User Story 2 - Prueba de carga en un entorno temporal en cada PR (P2)

**Objetivo**: en cada ejecución de la cadena, un entorno temporal con carga y las 4 métricas recogidas y adjuntas.

**Prueba independiente**: quickstart.md, paso 4 (en local) y paso 5 (en el PR).

- [x] T015 [P] [US2] Pruebas primero en `.github/scripts/tests/test_rendimiento_ci.py`, con `unittest` y sin red (data-model.md, `rendimiento.json`). Deben fallar.
  - cuantil con la interpolación de `histogram_quantile`, cubo `+Inf` y sin datos;
  - diferencia de vectores entre `inicio` y `fin`, con series que solo existen al final;
  - cálculo de peticiones, errores 5xx, tasa, peticiones por segundo, latencia p95 en ms y memoria p95 en MiB;
  - `diferencia_recuento_pct`;
  - lectura de `ventana.json` y `k6-resumen.json`;
  - espera de la muestra posterior a `fin` con un servidor falso;
  - `estado: "error"` con `motivo`;
  - reintentos de la captura.
- [x] T016 [US2] `.github/scripts/rendimiento_ci.py medir` hasta que pasen las pruebas de T015 (research R9 y R10; contracts/carga-y-medicion.md, «rendimiento_ci.py medir»)
- [x] T017 [P] [US2] `docker-compose.ci.yml` (research R8):
  - `app`: `vendor/` del runner con `!override`, `APP_ENV=ci`, `APP_DEBUG=false`, `APP_URL=http://app:8080`, `MAIL_MAILER=log`, sin puerto publicado (`!reset`);
  - `mongodb`: sin puerto publicado;
  - servicio `renderizador` (`grafana/grafana-image-renderer:v5.12.12`);
  - Grafana con `GF_RENDERING_SERVER_URL` y `GF_RENDERING_CALLBACK_URL`.
- [x] T018 [US2] `.github/scripts/entorno-rendimiento.sh arrancar|bajar` (contracts/carga-y-medicion.md):
  - proyecto `pmbok-ci`, puertos 19090 y 13000;
  - construcción con el UID y el GID actuales y `up -d --wait --wait-timeout 300`;
  - `php artisan optimize`;
  - diagnóstico si no arranca;
  - `down -v --remove-orphans`.
- [x] T019 [US2] Pasos 8a a 8e en `.github/workflows/ci.yml` con sus condiciones (contracts/comentario-rendimiento.md, «Pasos nuevos del job `calidad`») y `timeout-minutes: 30`
- [x] T020 [US2] Validar `.github/workflows/ci.yml` con actionlint 1.7.12 (`rhysd/actionlint:1.7.12`)
- [x] T021 [US2] Verificar en local (quickstart.md, paso 4): Verificado en el CI del PR #34 (ejecución 47916275826): entorno, carga, medición con `estado: "ok"`, diferencia de recuento 0.0 %, captura PNG y bajada; en local, el ciclo completo se cortó por falta de memoria del equipo.
  - arrancar, cargar, medir y bajar dejan `rendimiento.json` con `estado: "ok"`, `diferencia_recuento_pct` ≤ 1 y la captura PNG;
  - con el healthcheck de `app` roto, `arrancar` falla con diagnóstico;
  - `bajar` no deja contenedores.

**Checkpoint**: la cadena levanta el entorno, carga, mide y lo elimina.

## Phase 5: User Story 3 - Métricas y captura en el comentario del PR (P2)

**Objetivo**: el comentario único del PR incluye las 4 métricas y el enlace a la captura.

**Prueba independiente**: quickstart.md, paso 5.

- [x] T022 [P] [US3] Pruebas primero en `.github/scripts/tests/test_informe_ci.py` (contracts/comentario-rendimiento.md). Deben fallar.
  - fila «Rendimiento (entorno, carga y métricas)» con el peor resultado de `entorno`, `carga` y `metricas`;
  - `cadena_correcta` la tiene en cuenta;
  - sección con las 4 métricas y el recuento;
  - sin `rendimiento.json`, el motivo según los pasos;
  - `estado: "error"` con `-` y el motivo;
  - sustitución de `{{ENLACE_CAPTURA}}` y el caso sin enlace;
  - `resumen.md` incluye la sección;
  - la marca no cambia.
- [x] T023 [US3] Ampliar `.github/scripts/informe_ci.py` hasta que pasen las pruebas de T022 y sin romper las 16 de la 016: `PASO_ENTORNO`, `PASO_CARGA`, `PASO_METRICAS`, lectura de `coverage/informe/rendimiento.json`, sección y `ENLACE_CAPTURA` en `comentar`
- [x] T024 [US3] En `.github/workflows/ci.yml`: `PASO_ENTORNO`, `PASO_CARGA` y `PASO_METRICAS` en el paso del informe y `ENLACE_CAPTURA: ${{ steps.captura.outputs.artifact-url }}` en el del comentario; volver a validar con actionlint
- [x] T025 [US3] Verificar en el PR de la spec (quickstart.md, paso 5): Verificado en el PR #34: pasos nuevos en verde, fila y sección de rendimiento con la captura en el comentario y 190 s entre los pasos de rendimiento.
  - la ejecución tiene los pasos nuevos;
  - el comentario tiene la fila y la sección de rendimiento con el enlace a `panel-rendimiento`;
  - los pasos de rendimiento suman menos de 5 min (SC-003 y SC-004).

## Phase 6: Polish & Cross-Cutting Concerns

- [x] T026 [P] `README.md`: sección «Métricas y prueba de carga» (`/metrics` y quién puede leerlo, el panel en Grafana, `bash .github/scripts/prueba-carga.sh`, el usuario de la carga y el entorno temporal en local)
- [x] T027 [P] `CLAUDE.md`: línea «Hecho (spec 011)» con `App\Services\Metricas`, `/metrics` solo en la red interna, el panel `pmbok-rendimiento` y la carga con k6
- [x] T028 Pint, Larastan y Pest con cobertura en el contenedor (`app/` ≥ 80 %), `python -m unittest discover -s .github/scripts/tests` y actionlint, todo en verde
- [x] T029 Revisión del diff con `code-reviewer` y `security-reviewer` (acceso a `/metrics`, cardinalidad, scripts de shell); corregir lo CRITICAL y lo HIGH
- [x] T030 Marcar las tareas hechas en este archivo y abrir el PR `feat/011-observabilidad` → `main` (cierra el issue #15) con los criterios de aceptación de la ficha

## Dependencies

- **Setup (T001, T002)** → todo lo demás. T003 → T004 → Historia 1.
- **Historia 1**:
  - T005 y T006 → T007 y T008;
  - T010 → T011;
  - T011 y T012 → T013;
  - T007, T008, T009 y T013 → T014.
- **Historia 2** necesita la Historia 1 (métricas, panel, seeder y guion):
  - T015 → T016;
  - T017 → T018;
  - T016 y T018 → T019 → T020 → T021.
- **Historia 3** necesita la Historia 2 (pasos y `rendimiento.json`): T022 → T023 → T024 → T025. T025 exige el PR abierto y la 016 en `main` o en la rama.
- **Pulido** al final; T030 cierra.

## Parallel Example

```text
# Historia 1, después de T004:
T005 tests/Feature/Metricas/RegistroDeMetricasTest.php
T006 tests/Feature/Metricas/ExposicionDeMetricasTest.php
T009 docker/grafana/dashboards/rendimiento.json
T010 tests/Feature/Metricas/DatosDeCargaTest.php
T012 docker/k6/carga.js

# Historia 2:
T015 .github/scripts/tests/test_rendimiento_ci.py
T017 docker-compose.ci.yml
```

## Implementation Strategy

1. **MVP (Historia 1)**: T001 a T014. Con esto, la observabilidad en local se demuestra en vivo, que es lo que no cae si falta tiempo (`plan.md` 3.6, punto 4).
2. **Historia 2**: el entorno temporal y la carga en CI. Se puede fusionar sin la 3 si hace falta, porque el job ya falla si la carga no corre.
3. **Historia 3**: el comentario ampliado, que cierra `P§7.5`.
4. **Pulido y PR**.
