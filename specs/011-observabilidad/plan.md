# Plan de implementación: Observabilidad: métricas, Prometheus y Grafana en local y en CI

**Rama**: `feat/011-observabilidad` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/011-observabilidad/spec.md` y ficha 011 de `plan.md` (secciones 3.6 y 7.2).

## Resumen

La aplicación registra, en un middleware global, la duración y la memoria de cada petición en dos histogramas de Prometheus guardados en APCu (`S-12`). Los expone en `/metrics` solo hacia la red interna. Un panel de Grafana versionado (`docker/grafana/dashboards/rendimiento.json`) muestra la latencia p95, la tasa de errores, las peticiones por segundo y la memoria. Un guion de k6 de un minuto genera carga en local con un solo comando.

En CI, el job `calidad` de la 016 suma cuatro pasos:
1. levanta un entorno temporal con el mismo `docker-compose.yml` y un `docker-compose.ci.yml` encima (app, MongoDB, Prometheus, Grafana y el renderizador de imágenes de Grafana);
2. ejecuta la carga;
3. calcula las 4 métricas del periodo a partir de Prometheus y captura el panel;
4. elimina el entorno.

El comentario del PR añade una sección de rendimiento con el enlace a la captura. Las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (Laravel 13) en la aplicación; JavaScript de k6 para la carga; Bash y Python 3 (biblioteca estándar) en CI; JSON del panel de Grafana.

**Dependencias principales**:
- `promphp/prometheus_client_php` ^2.15 (nueva en `composer.json`, justificada por ADR-009 y `S-12`);
- imágenes `grafana/k6:2.4.0` y `grafana/grafana-image-renderer:v5.12.12`;
- de la 015: `prom/prometheus:v3.16.0` y `grafana/grafana:13.3.2`;
- de la 016: el workflow `ci.yml` y `informe_ci.py`.

**Almacenamiento**: memoria compartida APCu para los contadores (se pierden al reiniciar la app); la serie temporal, en el volumen de Prometheus (local) o en el entorno temporal (CI). Sin colecciones nuevas en MongoDB.

**Pruebas**:
- Pest (test-first) para el registro, la exposición, el acceso por red, el fallo seguro y el seeder;
- `unittest` para `rendimiento_ci.py` y la sección nueva de `informe_ci.py`;
- actionlint para el YAML;
- la validación de punta a punta está en [quickstart.md](quickstart.md).

**Plataforma**: contenedor `app` (PHP-FPM + Nginx) de la 001; runner `ubuntu-24.04`; Docker Desktop en local.

**Tipo de proyecto**: aplicación web Laravel existente más automatización de CI.

**Objetivos de rendimiento**:
- el registro de una petición cuesta microsegundos (APCu);
- el monitoreo añade menos de 5 minutos al job (SC-004): unos 90 s de arranque, 70 s de carga, unos 30 s de medición y captura, y la bajada del entorno.

**Restricciones**:
- sin secretos propios ni servicios de pago (FR-020) y versiones fijadas (FR-019);
- `docs/` no cambia: los componentes y nodos ya existen en `docs/arquitectura.json`, y k6 en local es un contenedor de un solo uso, no un nodo nuevo;
- la cobertura del Quality Gate sigue ≥ 80 %.

**Escala/alcance**:
- 1 middleware, 1 controlador, 1 servicio, 1 archivo de configuración y 1 seeder en la app;
- 1 panel, 1 guion de k6 y 1 override de Compose;
- 2 scripts de shell y 1 de Python nuevos, y 1 de Python ampliado;
- 4 pasos nuevos en el workflow.

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | No toca el dominio. Apoya el dominio de desempeño de **medición** (rendimiento del producto) y el de **entrega**. | Cumple |
| II. Aislamiento y mínimo privilegio | `/metrics` solo responde a la red interna (404 fuera) y no expone datos de proyectos ni de personas. Los permisos del workflow no cambian. | Cumple |
| III. Trazabilidad | Cada ejecución adjunta las métricas, el resumen de k6 y la captura; el comentario lo resume. No hay acciones de usuario nuevas que auditar. | Cumple |
| IV. Test-first | Las pruebas de Pest y de `unittest` se escriben antes que el código y fallan primero. La cobertura de `app/` se mantiene ≥ 80 %. | Cumple |
| V. Calidad continua | Completa la cadena: «cuando exista, métricas con Prometheus y un panel de Grafana» en cada PR y en `main`. | Cumple |
| VI. Usabilidad y presentación | El panel, el comentario y los mensajes están en español. Sin vistas nuevas. | Cumple |
| VII. MVC simple | Middleware y controlador delgados; la lógica está en `App\Services\Metricas`. La única dependencia nueva es el cliente de Prometheus que nombra ADR-009. Sin servicios nuevos en el entorno local; el renderizador solo existe en CI (`DE-16`). | Cumple |
| VIII. Specs pequeñas | Historia 1 (local) entregable sola; las Historias 2 y 3 (CI) son lo primero que cae (`plan.md` 3.6). | Cumple |
| Restricciones técnicas | PHP 8.4, Laravel 13, MongoDB 8.0; Prometheus y Grafana de la 015; todo gratuito y sin internet en la demo local. | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/011-observabilidad/
├── spec.md
├── plan.md                       # este archivo
├── research.md                   # fase 0
├── data-model.md                 # fase 1: métricas, ventana y resultado de la carga
├── quickstart.md                 # fase 1: validación en local y en un PR
├── contracts/
│   ├── metricas-http.md          # /metrics: acceso, formato, nombres y etiquetas
│   ├── panel-rendimiento.md      # panel de Grafana: uid, gráficas y consultas
│   ├── carga-y-medicion.md       # scripts, variables, archivos que dejan y códigos de salida
│   └── comentario-rendimiento.md # sección nueva del comentario y pasos nuevos del workflow
├── checklists/
│   └── requirements.md
└── tasks.md                      # /speckit-tasks
```

### Código (raíz del repositorio)

```text
app/
├── Http/
│   ├── Controllers/MetricasController.php     # GET /metrics (solo red interna)
│   └── Middleware/RegistrarMetricas.php       # global, el primero de la pila
├── Providers/AppServiceProvider.php           # registro de CollectorRegistry (APCng o InMemory)
└── Services/Metricas.php                      # registrar petición, exponer, normalizar etiquetas
config/metricas.php                            # almacén, redes permitidas, cubos, espacio de nombres
bootstrap/app.php                              # prepend del middleware
routes/web.php                                 # ruta /metrics sin sesión ni cookies
database/seeders/DatosDeCargaSeeder.php        # usuario y proyectos de la carga
phpunit.xml                                    # METRICAS_ALMACEN=memoria
tests/
├── Feature/Metricas/RegistroDeMetricasTest.php
├── Feature/Metricas/ExposicionDeMetricasTest.php
├── Feature/Metricas/DatosDeCargaTest.php
└── Unit/MetricasTest.php
docker/
├── grafana/dashboards/rendimiento.json        # sustituye a .gitkeep
└── k6/carga.js
docker-compose.ci.yml                          # override del entorno temporal (renderizador incluido)
.github/
├── workflows/ci.yml                           # 4 pasos nuevos, timeout 30 min
└── scripts/
    ├── entorno-rendimiento.sh                 # arrancar | bajar
    ├── prueba-carga.sh                        # seeder + k6 (local y CI)
    ├── rendimiento_ci.py                      # medir: Prometheus + captura
    ├── informe_ci.py                          # + paso y sección de rendimiento
    └── tests/
        ├── test_rendimiento_ci.py
        └── test_informe_ci.py                 # + casos de la sección de rendimiento
README.md                                      # sección «Métricas y prueba de carga»
.env.example                                   # METRICAS_*, CARGA_* comentadas
```

**Decisión de estructura**: el código de la app sigue el MVC de la constitución (principio VII). La configuración de infraestructura va en `docker/`, junto a la de Prometheus y Grafana de la 015. Los scripts de CI van en `.github/scripts/`, como en la 016. La carga local se lanza con el mismo script que en CI (FR-021).

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
