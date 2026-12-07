# Contrato: workflow `ci.yml`

## Disparadores

| Evento | Rama | Tipos | Comentario |
|---|---|---|---|
| `pull_request` | `main` (rama destino) | `opened`, `synchronize`, `reopened`, `ready_for_review` | Sí |
| `push` | `main` | - | No |

## Job `calidad` («Análisis estático, tests y SonarQube»)

Este es el nombre del check que la protección de rama (sección 9.3 de `plan.md`) debe exigir: **`CI / Análisis estático, tests y SonarQube`**.

Contenedores de servicio: `mongodb` (`mongo:8.0.38`, puerto 27017) y `sonarqube` (`sonarqube:26.12.0.136340-community`, puerto 9000).

| # | Paso (id) | Paso del JSON | Comando | Se ejecuta si |
|---|---|---|---|---|
| 1 | Checkout | - | `actions/checkout` | siempre |
| 2 | PHP 8.4 | - | `shivammathur/setup-php` (`mongodb-2.5.10`, `pcov`) | siempre |
| 3 | `composer` | - | `composer install --no-interaction --no-progress --prefer-dist` + `.env` y clave | siempre |
| 4 | `pint` | Ejecutar análisis estático | `vendor/bin/pint --test` | `composer` correcto |
| 5 | `larastan` | Ejecutar análisis estático | `vendor/bin/phpstan analyse --no-progress --error-format=github` | `composer` correcto |
| 6 | `pest` | Ejecutar tests con cobertura | `vendor/bin/pest --coverage --coverage-clover=coverage/clover.xml --log-junit=coverage/junit.xml` | `composer` correcto |
| 7 | `sonar_preparar` | - | `.github/scripts/preparar-sonarqube.sh` (espera `UP` y salud `GREEN`) | `composer` correcto |
| 8 | `sonar` | Analizar calidad y cobertura; ¿Quality Gate aprobado? | `.github/scripts/analizar-sonarqube.sh` | `sonar_preparar` correcto |
| 9 | Informe | adjuntar informe como artefacto (ESC-08) | `python3 .github/scripts/informe_ci.py generar` | no cancelado |
| 10 | `artefacto` | idem | `actions/upload-artifact` → `informe-calidad` | no cancelado |
| 11 | Comentario | Publicar comentario en el PR | `python3 .github/scripts/informe_ci.py comentar` | no cancelado y evento `pull_request` |

## Resultado

- **Éxito** solo si los pasos 3 a 8 terminan bien.
- **Fallo** si falla cualquiera: test roto, error de Pint, error de Larastan, Quality Gate en `ERROR`, servidor que no arranca o tiempo de espera superado (5 minutos para el arranque y 5 para el Quality Gate).
- El job tiene un límite de 20 minutos.

## Permisos

```yaml
permissions:
  contents: read          # workflow
jobs.calidad.permissions:
  contents: read
  pull-requests: write    # solo para el comentario
```

Sin secretos del repositorio: solo `GITHUB_TOKEN`. Las credenciales de SonarQube se crean en la ejecución y se enmascaran en el log.

## Concurrencia

`group: ci-<número del PR o ref>`; `cancel-in-progress` solo en `pull_request`.
