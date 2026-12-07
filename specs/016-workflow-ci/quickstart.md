# Guía rápida de validación: Workflow de CI (spec 016)

## En local (sin GitHub)

Requisitos: Docker y Python 3. En Windows, desde Git Bash, antepón `MSYS_NO_PATHCONV=1` a los `docker run` con rutas de contenedor. Los comandos son para Git Bash o una shell POSIX, desde la raíz del repositorio. Usan nombres propios (`pmbok016-*`) y no publican puertos, así que no chocan con el entorno de `docker compose`.

```bash
# 1. Validar el YAML
docker run --rm -v "$PWD:/repo" -w /repo rhysd/actionlint:1.7.12 -color

# 2. Pruebas del script del informe
python -m unittest discover -s .github/scripts/tests -v

# 3. Red, MongoDB efímera e imagen de la app (la de la 001)
docker network create pmbok016-red
docker run -d --name pmbok016-mongo --network pmbok016-red mongo:8.0.38
docker build -t pmbok016/app:ci docker/app

# 4. Los mismos pasos que el workflow, dentro de la imagen de la app
docker run --rm --network pmbok016-red -v "$PWD:/var/www/html" -v pmbok016-vendor:/var/www/html/vendor \
  -e MONGODB_URI=mongodb://pmbok016-mongo:27017 --entrypoint sh pmbok016/app:ci -c '
    composer install --no-interaction --no-progress --prefer-dist &&
    { [ -f .env ] || cp .env.example .env; } && php artisan key:generate --no-interaction &&
    vendor/bin/pint --test &&
    php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress &&
    vendor/bin/pest --coverage --coverage-clover=coverage/clover.xml --log-junit=coverage/junit.xml'

# 5. SonarQube efímero en la misma red, sin publicar el :9000
docker run -d --name pmbok016-sonar --network pmbok016-red -e SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true \
  sonarqube:26.12.0.136340-community
# La imagen de SonarQube trae bash y curl (no wget): sirve para ejecutar la preparación.
docker run --rm --network pmbok016-red -v "$PWD:/repo" -w /repo -e SONAR_HOST_URL=http://pmbok016-sonar:9000   --entrypoint bash sonarqube:26.12.0.136340-community .github/scripts/preparar-sonarqube.sh   # imprime SONAR_TOKEN=...
# El análisis monta el código en /var/www/html, la ruta del Clover de la imagen de la app:
SONAR_HOST_URL=http://pmbok016-sonar:9000 SONAR_TOKEN=<token> DOCKER_NETWORK=pmbok016-red   RUTA_EN_CONTENEDOR=/var/www/html .github/scripts/analizar-sonarqube.sh

# 6. Informe (en la misma red, porque el :9000 no está publicado)
docker run --rm --network pmbok016-red -v "$PWD:/repo" -w /repo -e SONAR_HOST_URL=http://pmbok016-sonar:9000   -e SONAR_TOKEN=<token> -e PASO_COMPOSER=success -e PASO_PINT=success -e PASO_LARASTAN=success   -e PASO_PEST=success -e PASO_SONAR_PREPARAR=success -e PASO_SONAR=success   python:3.12-slim python3 .github/scripts/informe_ci.py generar
cat coverage/informe/resumen.md

# 7. Limpieza
docker rm -f pmbok016-mongo pmbok016-sonar; docker network rm pmbok016-red; docker volume rm pmbok016-vendor
rm -rf coverage .env   # .env lo crea el paso 4 si no existía
```

Resultados esperados:

- actionlint sin errores; las pruebas del script en verde.
- Pint, Larastan y Pest terminan con código 0; Pest escribe `coverage/clover.xml` y `coverage/junit.xml`.
- El análisis termina con `QUALITY GATE STATUS: PASSED` y el informe muestra el Quality Gate en `OK`.
- **En rojo**: un `expect(true)->toBeFalse()` en un test, un espacio de más en un archivo PHP o un tipo de retorno erróneo hacen que Pest, Pint o Larastan terminen con código distinto de 0. Bajar la cobertura de `app/` por debajo del 80 % (por ejemplo, una clase sin probar) deja el Quality Gate en `ERROR` y el análisis termina con error. Se revierte después.

## En GitHub (estado de verificación)

1. ~~Abrir el PR de la spec hacia `main`: `gh run list --workflow ci.yml` muestra la ejecución.~~ Verificado (PR #32, ejecución `47905500236`, y PRs siguientes).
2. ~~Al terminar, el PR tiene el comentario con tests, cobertura, Quality Gate y enlace al artefacto `informe-calidad`.~~ Verificado (`<!-- ci-016:comentario -->`).
3. **Pendiente para la demo:** subir un commit en un PR de demostración con un test roto para mostrar la ejecución en `failure`, el check en rojo y la actualización del comentario (`plan.md` §11.1).
4. ~~Tras fusionar: `gh run list --workflow ci.yml --branch main` muestra la ejecución del push, sin comentario.~~ Verificado en `main` (p. ej. ejecución `47933416322`).
5. **Pendiente de Ricardo:** activar la protección de rama exigiendo el check `CI / Análisis estático, tests y SonarQube` (`plan.md` §9.3).
