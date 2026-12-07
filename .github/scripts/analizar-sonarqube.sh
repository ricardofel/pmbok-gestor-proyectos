#!/usr/bin/env bash
# Analiza el código con sonar-scanner en Docker y espera el Quality Gate (spec 016, research R6).
# El escáner consulta la API de SonarQube hasta tener el resultado y termina con error si el
# Quality Gate no se aprueba o si se supera SONAR_ESPERA_QG_S (ADR-008).
#
# El código se monta en el contenedor en la misma ruta que tiene fuera (RUTA_EN_CONTENEDOR, por
# defecto el directorio actual) para que las rutas absolutas del Clover de PCOV coincidan. La imagen
# ya escribe su directorio de trabajo en /tmp, así que no necesita permisos sobre el código.
#
# Variables: SONAR_HOST_URL (por defecto http://localhost:9000), SONAR_TOKEN (obligatoria),
#            DOCKER_NETWORK (por defecto host), RUTA_EN_CONTENEDOR, SONAR_ESPERA_QG_S (300).
set -euo pipefail

IMAGEN_ESCANER="sonarsource/sonar-scanner-cli:12.5.0.4351_8.5.0"
SONAR_HOST_URL="${SONAR_HOST_URL:-http://localhost:9000}"
DOCKER_NETWORK="${DOCKER_NETWORK:-host}"
RUTA_LOCAL="$(pwd)"
RUTA_EN_CONTENEDOR="${RUTA_EN_CONTENEDOR:-$RUTA_LOCAL}"
SONAR_ESPERA_QG_S="${SONAR_ESPERA_QG_S:-300}"

if [ -z "${SONAR_TOKEN:-}" ]; then
    echo "::error::analizar-sonarqube: falta SONAR_TOKEN (lo crea preparar-sonarqube.sh)." >&2
    exit 1
fi

if [ ! -f coverage/clover.xml ]; then
    echo "::warning::analizar-sonarqube: no hay coverage/clover.xml; la cobertura será 0 y el Quality Gate fallará." >&2
fi

# MSYS_NO_PATHCONV evita que Git Bash en Windows reescriba las rutas del contenedor (pruebas locales).
MSYS_NO_PATHCONV=1 docker run --rm \
    --network "$DOCKER_NETWORK" \
    --volume "${RUTA_LOCAL}:${RUTA_EN_CONTENEDOR}" \
    --workdir "$RUTA_EN_CONTENEDOR" \
    --env SONAR_HOST_URL="$SONAR_HOST_URL" \
    --env SONAR_TOKEN \
    "$IMAGEN_ESCANER" \
    -Dsonar.projectBaseDir="$RUTA_EN_CONTENEDOR" \
    -Dsonar.qualitygate.wait=true \
    -Dsonar.qualitygate.timeout="$SONAR_ESPERA_QG_S"
