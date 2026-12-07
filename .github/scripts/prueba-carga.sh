#!/usr/bin/env bash
# Prueba de carga con k6 contra un proyecto de Compose ya arrancado (spec 011, research R6 y R7;
# contracts/carga-y-medicion.md). Igual en local (Git Bash en Windows, macOS, Linux) y en CI:
#   1. carga los datos de la prueba en el contenedor app del proyecto (idempotente);
#   2. anota el inicio en coverage/rendimiento/ventana.json;
#   3. lanza k6 (docker/k6/carga.js) en un contenedor de un solo uso dentro de la red del proyecto;
#   4. anota el fin. Sale con el código de k6: distinto de 0 si no se pudo iniciar sesión.
#
# Variables: PROYECTO_COMPOSE (pmbok-gestor-proyectos; en CI, pmbok-ci), CARGA_USUARIOS (10),
#            CARGA_DURACION (60s), CARGA_CORREO y CARGA_CLAVE (las del seeder).
# Requiere: bash y docker.
set -euo pipefail

PROYECTO_COMPOSE="${PROYECTO_COMPOSE:-pmbok-gestor-proyectos}"
CARGA_USUARIOS="${CARGA_USUARIOS:-10}"
CARGA_DURACION="${CARGA_DURACION:-60s}"
CARGA_CORREO="${CARGA_CORREO:-carga@pmbok.test}"
CARGA_CLAVE="${CARGA_CLAVE:-carga-local-2026}"
IMAGEN_K6="grafana/k6:2.4.0"
URL_APP="http://app:8080"

# Git Bash en Windows: que no traduzca las rutas de dentro de los contenedores (/scripts, /resultados).
export MSYS_NO_PATHCONV=1

fallar() {
    echo "::error::prueba-carga: $*" >&2
    exit 1
}

# Ruta del equipo en el formato que entiende docker (C:/... en Git Bash, igual en el resto).
ruta_para_docker() {
    if command -v cygpath > /dev/null 2>&1; then
        cygpath -m "$1"
    else
        printf '%s' "$1"
    fi
}

# Segundos Unix con decimales si el date del sistema los da (GNU), enteros si no (macOS).
ahora() {
    local marca
    marca="$(date +%s.%N)"
    case "$marca" in
        *N) date +%s ;;
        *) printf '%s' "${marca:0:14}" ;;
    esac
}

# Duración configurada en segundos para ventana.json. Las compuestas (1m30s) o con decimales las
# entiende k6, pero aquí quedan en null: la medición usa el inicio y el fin, no este valor.
segundos_de() {
    local duracion="$1"
    if [[ ! "$duracion" =~ ^([0-9]+)(s|m|h)?$ ]]; then
        echo null
        return
    fi
    case "${BASH_REMATCH[2]}" in
        m) echo $((BASH_REMATCH[1] * 60)) ;;
        h) echo $((BASH_REMATCH[1] * 3600)) ;;
        *) echo "${BASH_REMATCH[1]}" ;;
    esac
}

contenedor_app() {
    docker ps --quiet \
        --filter "label=com.docker.compose.project=${PROYECTO_COMPOSE}" \
        --filter "label=com.docker.compose.service=app" | head -n 1
}

escribir_ventana() {
    local inicio="$1" fin="$2"
    printf '{ "inicio": %s, "fin": %s, "usuarios": %s, "duracion_s": %s }\n' \
        "$inicio" "$fin" "$CARGA_USUARIOS" "$(segundos_de "$CARGA_DURACION")" > "$salida/ventana.json"
}

[[ "$CARGA_USUARIOS" =~ ^[1-9][0-9]*$ ]] || fallar "CARGA_USUARIOS debe ser un número entero positivo (vale «${CARGA_USUARIOS}»)."

raiz="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
salida="$raiz/coverage/rendimiento"
mkdir -p "$salida"
rm -f "$salida/ventana.json" "$salida/k6-resumen.json"

app="$(contenedor_app)"
[ -n "$app" ] || fallar "no hay un contenedor app en marcha en el proyecto ${PROYECTO_COMPOSE}; arráncalo antes (docker compose up -d)."

echo "Datos de la carga en ${PROYECTO_COMPOSE}..."
docker exec -e CARGA_CORREO="$CARGA_CORREO" -e CARGA_CLAVE="$CARGA_CLAVE" "$app" \
    php artisan db:seed --class=DatosDeCargaSeeder --force --no-interaction \
    || fallar "no se pudieron cargar los datos de la prueba."

# La descarga de la imagen no forma parte de la ventana de la carga.
docker image inspect "$IMAGEN_K6" > /dev/null 2>&1 \
    || docker pull --quiet "$IMAGEN_K6" > /dev/null \
    || fallar "no se pudo descargar ${IMAGEN_K6}."

echo "Carga: ${CARGA_USUARIOS} usuarios durante ${CARGA_DURACION} contra ${URL_APP} (${IMAGEN_K6})..."
inicio="$(ahora)"
escribir_ventana "$inicio" null

codigo=0
docker run --rm \
    --network "${PROYECTO_COMPOSE}_default" \
    --user "$(id -u):$(id -g)" \
    --volume "$(ruta_para_docker "$raiz/docker/k6"):/scripts:ro" \
    --volume "$(ruta_para_docker "$salida"):/resultados" \
    --env CARGA_URL="$URL_APP" \
    --env CARGA_USUARIOS="$CARGA_USUARIOS" \
    --env CARGA_DURACION="$CARGA_DURACION" \
    --env CARGA_CORREO="$CARGA_CORREO" \
    --env CARGA_CLAVE="$CARGA_CLAVE" \
    --env CARGA_RESUMEN=/resultados/k6-resumen.json \
    "$IMAGEN_K6" run --quiet --no-color /scripts/carga.js || codigo=$?

escribir_ventana "$inicio" "$(ahora)"

if [ "$codigo" -ne 0 ]; then
    echo "::error::prueba-carga: k6 terminó con el código ${codigo} (¿falló el inicio de sesión?)." >&2
fi
echo "Ventana de la carga y resumen de k6 en coverage/rendimiento/."
exit "$codigo"
