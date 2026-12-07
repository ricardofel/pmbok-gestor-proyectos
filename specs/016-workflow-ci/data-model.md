# Modelo de datos: Workflow de CI (spec 016)

No hay datos persistentes: todo vive en la ejecución del workflow. Estas son las estructuras que produce.

## Resultado de un paso

| Campo | Valores | Origen |
|---|---|---|
| nombre | Formato (Pint), Análisis estático (Larastan), Tests con cobertura (Pest), Quality Gate (SonarQube) | `ci.yml` |
| resultado | `success`, `failure`, `skipped`, `cancelled` | `steps.<id>.outcome` de GitHub Actions |

## Resumen de tests

| Campo | Tipo | Origen |
|---|---|---|
| total, fallidos, errores, omitidos | entero | atributos `tests`, `failures`, `errors`, `skipped` del `<testsuite>` raíz de `coverage/junit.xml` |
| pasan | entero | `total - fallidos - errores - omitidos` |
| tiempo | segundos | atributo `time` |

## Cobertura

| Campo | Tipo | Origen |
|---|---|---|
| porcentaje de líneas | decimal, 1 cifra | `coveredstatements / statements` del `<metrics>` del `<project>` de `coverage/clover.xml` |

Si no hay Clover (Pest no llegó a ejecutarse), la cobertura figura como «sin datos».

## Quality Gate

| Campo | Tipo | Origen |
|---|---|---|
| estado | `OK`, `ERROR`, `NONE` o «sin datos» | `api/qualitygates/project_status` |
| condiciones | lista de (métrica, comparador, umbral, valor, estado) | idem |
| medidas | cobertura, bugs, vulnerabilidades, *code smells*, duplicación, líneas | `api/measures/component` |
| incidencias | lista (tipo o impacto, severidad, archivo, línea, mensaje), hasta 500 | `api/issues/search` |

## Informe (artefacto `informe-calidad`)

```text
coverage/informe/
├── resumen.md          # lo mismo que el comentario, más condiciones y listado de incidencias
├── comentario.md       # cuerpo del comentario, con {{ENLACE_INFORME}} sin sustituir
├── quality-gate.json   # respuesta de api/qualitygates/project_status
├── medidas.json        # respuesta de api/measures/component
├── incidencias.json    # respuesta de api/issues/search
├── junit.xml           # copia del informe de Pest
└── clover.xml          # copia de la cobertura de Pest
```

## Comentario del PR

Uno por PR, identificado por la marca oculta `<!-- ci-016:comentario -->` en su primera línea. Se crea la primera vez y se edita en las siguientes ejecuciones. Formato en [contracts/comentario-pr.md](contracts/comentario-pr.md).
