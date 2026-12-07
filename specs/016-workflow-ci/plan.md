# Plan de implementación: Workflow de CI: análisis estático, tests y SonarQube

**Rama**: `feat/016-workflow-ci` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/016-workflow-ci/spec.md` y ficha 016 de `plan.md` (secciones 7.2 y 9).

## Resumen

Un workflow de GitHub Actions (`.github/workflows/ci.yml`) que en cada PR hacia `main` y en cada push a `main` ejecuta, en un solo job del runner alojado: Pint, Larastan, Pest con cobertura PCOV contra un contenedor de servicio `mongo:8.0.38`, y un análisis en un SonarQube Community Build efímero (otro contenedor de servicio) que espera un Quality Gate propio sobre el código completo. Siempre adjunta el informe como artefacto (`DE-12`) y, en los PR, publica o actualiza un comentario con tests, cobertura, estado del Quality Gate y enlace al artefacto. Las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: YAML de GitHub Actions; Bash para preparar SonarQube; Python 3 (biblioteca estándar) para el informe y el comentario. PHP 8.4 en el runner para la aplicación.

**Dependencias principales**: `actions/checkout` 7.0.1, `shivammathur/setup-php` 2.40.0, `actions/cache` 6.1.0, `actions/upload-artifact` 7.0.2; imágenes `mongo:8.0.38`, `sonarqube:26.12.0.136340-community` y `sonarsource/sonar-scanner-cli:12.5.0.4351_8.5.0`.

**Almacenamiento**: ninguno persistente; MongoDB y SonarQube desaparecen con el job.

**Pruebas**: las de la aplicación (Pest) son la entrada del workflow. El script del informe tiene pruebas propias con `unittest` (`.github/scripts/tests/`). El YAML se valida con actionlint 1.7.12.

**Plataforma**: runner alojado `ubuntu-24.04` de GitHub; en local, Docker.

**Tipo de proyecto**: automatización de CI sobre la aplicación Laravel existente.

**Objetivos de rendimiento**: una ejecución en menos de 10 minutos (SC-005).

**Restricciones**: sin secretos del repositorio ni servicios de pago (FR-017); permisos mínimos (FR-012); versiones fijadas (FR-013); no se tocan `docker-compose.yml`, `docker/`, vistas, CSS, `docs/`, `plan.md` ni `CLAUDE.md`.

**Escala/alcance**: 1 workflow, 1 job, 2 contenedores de servicio, 3 scripts.

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | No toca el dominio. Apoya los dominios de desempeño de **entrega** (calidad del producto) y de **medición** (cobertura, Quality Gate). | Cumple |
| II. Aislamiento y mínimo privilegio | `permissions:` mínimos: `contents: read` y solo `pull-requests: write` en el job; credenciales de SonarQube de un solo uso. | Cumple |
| III. Trazabilidad | Cada ejecución deja su informe como artefacto y el comentario en el PR. | Cumple |
| IV. Test-first | El script del informe se escribe con sus pruebas primero; la cadena se prueba en rojo (test roto, error de Pint y de Larastan, Quality Gate) antes de darla por buena. Quality Gate con cobertura ≥ 80 %. | Cumple |
| V. Calidad continua | Es la implementación de este principio: Pint, Larastan, Pest, SonarQube con Quality Gate bloqueante y comentario en cada PR. Las métricas con Prometheus y Grafana son de la 011. | Cumple |
| VI. Usabilidad y presentación | El comentario y el informe están en español. | Cumple |
| VII. MVC simple | No cambia la aplicación ni añade dependencias a la app; las herramientas de CI son las de los nodos del JSON (`gha`, `mongo-ci`, `sonar-ci`). | Cumple |
| VIII. Specs pequeñas | Un workflow demostrable en un PR de prueba. | Cumple |
| Restricciones técnicas | PHP 8.4, `mongodb` 2.5.10, PCOV y MongoDB 8.0.38, como en local; solo herramientas gratuitas. | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/016-workflow-ci/
├── spec.md
├── plan.md              # este archivo
├── research.md          # decisiones técnicas (fase 0)
├── data-model.md        # fase 1: informe y comentario
├── quickstart.md        # fase 1: cómo validar la spec en local y en el PR
├── contracts/
│   ├── workflow-ci.md   # disparadores, pasos, permisos y resultado
│   └── comentario-pr.md # formato del comentario
├── checklists/
│   └── requirements.md
└── tasks.md             # /speckit-tasks
```

### Código (raíz del repositorio)

```text
.github/
├── workflows/
│   └── ci.yml                      # la cadena de calidad
└── scripts/
    ├── preparar-sonarqube.sh       # espera, contraseña, token, proyecto y Quality Gate
    ├── analizar-sonarqube.sh       # sonar-scanner en Docker con espera del Quality Gate
    ├── informe_ci.py               # generar el informe y publicar el comentario
    └── tests/
        └── test_informe_ci.py      # pruebas del informe (unittest)
sonar-project.properties            # clave del proyecto, fuentes, tests e informes
```

`composer.json` y `phpunit.xml` no necesitan cambios: Pest ya acepta `--coverage-clover` y `--log-junit`, PCOV se activa desde `setup-php` y `coverage/` ya está en `.gitignore`.

**Decisión de estructura**: los scripts de apoyo van en `.github/scripts/`, junto al workflow que los usa, y no en la raíz ni en `docker/` (de la 015).

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
