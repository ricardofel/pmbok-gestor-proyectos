# Investigación: Workflow de CI (spec 016)

Decisiones técnicas de la spec 016. Las versiones se comprobaron el 2026-12-07 en los registros (etiquetas de GitHub y Docker Hub) y, salvo lo que solo existe en GitHub, ejecutándolas en local con Docker.

## R1. Dónde corre PHP: en el runner, con `setup-php`

- **Decisión**: los pasos de PHP (Composer, Pint, Larastan, Pest) corren **directamente en el runner** de GitHub (`ubuntu-24.04`), con `shivammathur/setup-php` 2.40.0: PHP 8.4, extensiones `mongodb-2.5.10` y `pcov`, cobertura con PCOV y `memory_limit` de 1 GB. Las dependencias de Composer se guardan en caché con `actions/cache` usando el hash de `composer.lock`.
- **Por qué**: el diagrama «Entorno efímero de CI» pone `gha`, `analisis-estatico` y `pruebas` en el nodo `runner`, y solo MongoDB y SonarQube como contenedores en él. Las versiones (PHP 8.4, extensión `mongodb` 2.5.10, PCOV) son las de la imagen local de la spec 001 (research R2 y R10 de 001). `setup-php` es la forma habitual y rápida de tener PHP en los runners.
- **Alternativas descartadas**: construir la imagen `docker/app` en cada ejecución y correr los pasos dentro (más lento, y el JSON no tiene un contenedor `app` en este paso: el `app (efímera)` es de la spec 011); usar la imagen como `container:` del job (mismo coste de construcción).

## R2. MongoDB efímera: contenedor de servicio `mongo:8.0.38`

- **Decisión**: contenedor de servicio `mongo:8.0.38` con su puerto 27017 publicado en el runner y *healthcheck* con `mongosh`. Los tests usan `MONGODB_URI=mongodb://127.0.0.1:27017` y la base de datos `pmbok_test` (fijada en `phpunit.xml`).
- **Por qué**: es el nodo `mongo-ci` del JSON (`mongo:8.0`), con el mismo parche que el entorno local (`docker-compose.yml` de la 001). GitHub espera a que el *healthcheck* pase antes del primer paso.

## R3. SonarQube efímero: contenedor de servicio Community Build

- **Decisión**: contenedor de servicio `sonarqube:26.12.0.136340-community` (SonarQube Community Build, la edición gratuita), con `SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true` y el puerto 9000 publicado en el runner. Arranca junto con el job y se espera con un límite de 5 minutos (`/api/system/status` = `UP`) antes del análisis, así que su arranque lento se solapa con Composer, Pint, Larastan y Pest.
- **Por qué**: es el nodo `sonar-ci` (`sonarqube (efímero) :9000`) y la opción A de ADR-008. Desde 2025 la edición Community se llama «Community Build» y se versiona como `AA.M`; 26.12 es la última publicada.
- **Dependencia con 015**: el JSON pide el mismo contenedor que en local (ADR-008, opción A). La spec 015 aún no ha fijado su versión: debe usar la misma etiqueta, o esta se cambia a la de 015.
- **Alternativas descartadas**: SonarCloud (servicio en la nube, `DE-05`); SonarQube persistente (opción B de ADR-008, fuera de alcance).

## R4. Preparación del servidor efímero sin secretos

- **Decisión**: un script (`.github/scripts/preparar-sonarqube.sh`) cambia la contraseña por defecto del administrador por una aleatoria de la ejecución, crea un token de análisis, crea el proyecto `pmbok-gestor-proyectos`, crea el Quality Gate «PMBOK» con las condiciones de R5 y lo asigna al proyecto. El token se enmascara en el log (`::add-mask::`) y se pasa a los pasos siguientes por `GITHUB_ENV`.
- **Por qué**: el servidor nace y muere con el job, así que no hacen falta secretos del repositorio (FR-017) ni configuración manual. Las credenciales no sobreviven a la ejecución.

## R5. Quality Gate propio sobre el código completo

- **Decisión**: Quality Gate «PMBOK» con cuatro condiciones sobre el **código completo**: cobertura < 80 % → falla; calificación de fiabilidad, de seguridad o de mantenibilidad peor que A → falla. Se usan las métricas del modo de calidad que trae activo el servidor (en 26.x, el modo MQR: `software_quality_*_rating`).
- **Por qué**: SonarQube Community analiza cada ejecución como primer análisis de un servidor vacío, sin código nuevo con el que comparar (ADR-008). El Quality Gate por defecto («Sonar way») solo tiene condiciones sobre código nuevo y aprobaría siempre: no bloquearía nada. El 80 % sale de la constitución (principio IV).
- **Comprobado en local**: el servidor 26.12 acepta las métricas `software_quality_*_rating`. Al crear un Quality Gate, SonarQube le añade además sus cuatro condiciones «Clean as You Code» sobre código nuevo (`new_violations`, `new_coverage`, `new_duplicated_lines_density`, `new_security_hotspots_reviewed`); en un servidor vacío no hay código nuevo y no se evalúan, así que se dejan.
- **Alcance de la cobertura**: se mide sobre `app/` (lo mismo que `<source>` de `phpunit.xml`). `config/`, `database/` y `routes/` se analizan en busca de defectos, pero quedan fuera de la cobertura (`sonar.coverage.exclusions`).

## R6. Análisis: `sonar-scanner-cli` en Docker con la misma ruta

- **Decisión**: el análisis se lanza con la imagen `sonarsource/sonar-scanner-cli:12.5.0.4351_8.5.0`, montando el código en **la misma ruta** que tiene en el runner (`-v "$PWD:$PWD" -w "$PWD"`) para que las rutas absolutas del informe Clover de PCOV coincidan. Usa `sonar.qualitygate.wait=true` con `sonar.qualitygate.timeout=300`: el escáner espera el Quality Gate y termina en error si no se aprueba o si se supera el tiempo. La imagen del escáner ya deja su directorio de trabajo en `/tmp/.scannerwork` (el usuario del contenedor no puede escribir en el código del runner) y el SCM se desactiva (no hay código nuevo con el que comparar y el checkout es superficial).
- **Por qué**: la espera del Quality Gate la hace el propio escáner con la API de SonarQube, como pide ADR-008, sin código propio. La imagen oficial fija la versión del escáner y se ejecuta igual en local.
- **Alternativas descartadas**: `SonarSource/sonarqube-scan-action` (misma herramienta, pero en local no se puede reproducir igual); esperar el Quality Gate con un bucle propio sobre `api/ce/task` (duplica lo que el escáner ya hace).

## R7. Informe y comentario

- **Decisión**: un script de Python 3 sin dependencias (`.github/scripts/informe_ci.py`) con dos órdenes:
  - `generar`: lee `coverage/junit.xml` y `coverage/clover.xml` de Pest y, si hay servidor, la API de SonarQube (estado del Quality Gate con sus condiciones, medidas e incidencias). Escribe `coverage/informe/` (`resumen.md`, `quality-gate.json`, `medidas.json`, `incidencias.json` y copias del JUnit y el Clover) y el cuerpo del comentario.
  - `comentar`: publica o actualiza el comentario del PR con la API REST de GitHub, buscando el anterior por una marca oculta (`<!-- ci-016:comentario -->`).
- El informe se sube con `actions/upload-artifact` 7.0.2 como `informe-calidad` (14 días); su salida `artifact-url` es el enlace del comentario (`DE-12`, `S-14`).
- **Por qué Python**: está en el runner y en el equipo del equipo (ya se usa para los diagramas), se prueba en local sin GitHub, y la lógica (leer XML, armar Markdown) es más clara que en Bash.
- **Alternativas descartadas**: `actions/github-script` (JavaScript dentro del YAML, difícil de probar en local); acciones de terceros de comentarios (más dependencias y permisos).

## R8. Orden, continuación y resultado

- **Decisión**: los pasos van en el orden del proceso «Pipeline de Pull Request». Cada paso de calidad se ejecuta si las dependencias se instalaron, aunque haya fallado uno anterior (`if: ${{ !cancelled() && steps.composer.outcome == 'success' }}`). El informe, el artefacto y el comentario se ejecutan siempre que el job no se cancele (`!cancelled()`). El resultado del job es fallo si falla cualquier paso.
- **Por qué**: ESC-08 publica el comentario también cuando el Quality Gate falla, y el informe es más útil si muestra el estado de todos los pasos de una vez.

## R9. Disparadores, permisos, concurrencia y versiones fijadas

- **Disparadores**: `pull_request` (`opened`, `synchronize`, `reopened`, `ready_for_review`) y `push`, los dos sobre la rama `main`.
- **Permisos**: `contents: read` a nivel del workflow; el job añade solo `pull-requests: write` para el comentario. `persist-credentials: false` en el checkout.
- **Concurrencia**: grupo por PR (o por rama en `push`); en PR se cancela la ejecución anterior; en `main` no se cancela nada.
- **Tiempo máximo**: 20 minutos por job.
- **Acciones fijadas por SHA** con la versión en un comentario: `actions/checkout` 7.0.1, `shivammathur/setup-php` 2.40.0, `actions/cache` 6.1.0 y `actions/upload-artifact` 7.0.2. Runner `ubuntu-24.04` (no `ubuntu-latest`).
- **Validación del YAML**: `rhysd/actionlint:1.7.12` en Docker.

## R10. Verificación local

- Pint, Larastan y Pest con cobertura se ejecutan con la imagen de la 001 (`docker/app`) contra un `mongo:8.0.38` efímero en una red Docker propia, con los mismos comandos y opciones que el workflow.
- SonarQube y el escáner se ejecutan en la misma red sin publicar puertos, para no chocar con el `:9000` del entorno local de la 015.
- Lo que solo existe en GitHub (el run en `gh run list`, el comentario, el check en rojo, el enlace al artefacto) queda pendiente de verificar en el PR.
