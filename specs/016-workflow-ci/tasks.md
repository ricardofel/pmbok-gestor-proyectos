# Tareas: Workflow de CI: análisis estático, tests y SonarQube (spec 016)

**Entrada**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md).

**Pruebas**: el script del informe se escribe con sus pruebas primero (constitución, principio IV). La cadena se valida en local en verde y en rojo (quickstart).

Formato: `[ID] [P?] [Historia] Descripción`. `[P]`: puede hacerse en paralelo (archivos distintos).

## Fase 1: Preparación

- [x] T001 Comprobar y fijar versiones: SHA de `actions/checkout` 7.0.1, `shivammathur/setup-php` 2.40.0, `actions/cache` 6.1.0, `actions/upload-artifact` 7.0.2; imágenes `mongo:8.0.38`, `sonarqube:26.12.0.136340-community`, `sonarsource/sonar-scanner-cli:12.5.0.4351_8.5.0`, `rhysd/actionlint:1.7.12` (research R9).
- [x] T002 Crear la red, la MongoDB efímera y la imagen de la app para la verificación local (quickstart, paso 3).

## Fase 2: Base (bloquea las historias)

- [x] T003 [P] `sonar-project.properties`: clave `pmbok-gestor-proyectos`, fuentes `app,config,database,routes`, tests `tests`, Clover `coverage/clover.xml`, exclusión de cobertura de `config/`, `database/` y `routes/` (research R5).
- [x] T004 [P] `.github/scripts/preparar-sonarqube.sh`: espera acotada a `UP`, contraseña aleatoria, token, proyecto y Quality Gate «PMBOK» (research R4 y R5).
- [x] T005 [P] `.github/scripts/analizar-sonarqube.sh`: `sonar-scanner-cli` en Docker, misma ruta, `sonar.qualitygate.wait=true` con 300 s (research R6).
- [x] T006 Verificar en local los pasos de PHP en verde: `composer install`, Pint, Larastan y Pest con cobertura contra `pmbok016-mongo`.
- [x] T007 Verificar en local SonarQube efímero: preparar, analizar y Quality Gate `OK`; comprobar que la cobertura de SonarQube coincide con la de Pest.

## Fase 3: Historia 1 - La cadena bloquea un PR que no la cumple (P1)

- [x] T008 [H1] `.github/workflows/ci.yml`: disparadores, permisos, concurrencia, servicios `mongodb` y `sonarqube`, pasos 1 a 8 del contrato con su condición de ejecución (contracts/workflow-ci.md).
- [x] T009 [H1] Validar `ci.yml` con actionlint 1.7.12.
- [x] T010 [H1] Verificar en local los rojos: test roto (Pest ≠ 0), error de formato (Pint ≠ 0), error de tipos (Larastan ≠ 0) y Quality Gate en `ERROR` con cobertura < 80 % (análisis ≠ 0). Revertir cada prueba.

## Fase 4: Historia 2 - Comentario con los resultados (P1)

- [x] T011 [P] [H2] Pruebas primero en `.github/scripts/tests/test_informe_ci.py`: resumen de JUnit, cobertura de Clover, ausencia de archivos, estados de los pasos, Quality Gate OK/ERROR/sin datos, marca del comentario, sustitución del enlace, búsqueda del comentario existente (crear o editar). Deben fallar.
- [x] T012 [H2] `.github/scripts/informe_ci.py` (`generar` y `comentar`) hasta que pasen las pruebas de T011.
- [x] T013 [H2] Pasos 9 a 11 de `ci.yml`: informe, artefacto `informe-calidad` y comentario solo en `pull_request`.
- [x] T014 [H2] Verificar en local `generar` con los datos reales de T007 y T010 (verde y rojo) y `comentar` contra un servidor HTTP falso que imita la API de GitHub (crear y luego editar).

## Fase 5: Historia 3 - La misma cadena en `main` (P2)

- [x] T015 [H3] Comprobar en `ci.yml` que el `push` a `main` ejecuta los mismos pasos y que el comentario se salta (condición `github.event_name == 'pull_request'`).

## Fase 6: Cierre

- [x] T016 Revisar el YAML final con actionlint y la guía rápida de punta a punta.
- [x] T017 Limpiar los contenedores, la red y el volumen de la verificación local.
- [x] T018 Anotar lo pendiente en GitHub (run en `gh run list`, comentario, check en rojo, push a `main`) y lo que depende de la 015 y de Ricardo.

## Verificación en GitHub (2026-12-07)

- **Ejecución en `gh run list` y comentario automático en PR:** verificado en el PR #32 (ejecución `47905500236`, 220 tests, 98.9 % de cobertura, Quality Gate `OK` y comentario automático publicado) y en ejecuciones posteriores como el PR #38 (`47934516295`).
- **Push a `main`:** verificado tras fusionar PRs hacia `main` (por ejemplo, ejecución `47933416322` al fusionar el PR #35), ejecutando la cadena completa sin publicar comentario.
- **Dependencia de la 015:** SonarQube en Compose quedó cubierto al fusionarse el PR #33.
- **Pendiente de Ricardo / demo (`plan.md` §9.3 y §11.1):** activar la protección de rama en `main` exigiendo el check `CI / Análisis estático, tests y SonarQube`, y preparar el PR de demostración con un test roto para mostrar el check en rojo.

## Dependencias

- T001 → todo. T002 → T006, T007, T010.
- T003, T004, T005 → T007 → T008 → T009, T010.
- T011 → T012 → T013 → T014. T008 → T013, T015.
- Todo → T016 → T017 → T018.
