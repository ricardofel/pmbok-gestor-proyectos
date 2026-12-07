#!/usr/bin/env bash
# Prepara el SonarQube efímero del CI (spec 016, research R4 y R5):
#   1. espera a que arranque (límite: SONAR_ESPERA_S segundos);
#   2. cambia la contraseña por defecto del administrador por una aleatoria de esta ejecución;
#   3. crea un token, el proyecto y el Quality Gate «PMBOK» sobre el código completo;
#   4. deja SONAR_TOKEN en GITHUB_ENV (enmascarado en el log) para los pasos siguientes.
# El servidor desaparece con el job: no hay secretos del repositorio ni credenciales que sobrevivan.
#
# Variables: SONAR_HOST_URL (por defecto http://localhost:9000), SONAR_ESPERA_S (300),
#            SONAR_PROYECTO (pmbok-gestor-proyectos), GITHUB_ENV (la pone GitHub Actions).
# Requiere: bash, curl, sed y od.
set -euo pipefail

SONAR_HOST_URL="${SONAR_HOST_URL:-http://localhost:9000}"
SONAR_ESPERA_S="${SONAR_ESPERA_S:-300}"
SONAR_PROYECTO="${SONAR_PROYECTO:-pmbok-gestor-proyectos}"
SONAR_NOMBRE_PROYECTO="${SONAR_NOMBRE_PROYECTO:-Gestor de proyectos PMBOK}"
GATE="PMBOK"
COBERTURA_MINIMA=80
INTERVALO_S=5

fallar() {
    echo "::error::preparar-sonarqube: $*" >&2
    exit 1
}

# Llamada POST a la API con el usuario y la contraseña dados; falla si la respuesta no es 2xx.
api_post() {
    local credenciales="$1" ruta="$2"
    shift 2
    curl --silent --show-error --fail-with-body --user "$credenciales" \
        --request POST "${SONAR_HOST_URL}${ruta}" "$@"
}

esperar_arranque() {
    local limite=$((SECONDS + SONAR_ESPERA_S)) estado=""
    echo "Esperando a SonarQube en ${SONAR_HOST_URL} (máximo ${SONAR_ESPERA_S} s)..."
    while [ "$SECONDS" -lt "$limite" ]; do
        estado="$(curl --silent --max-time 5 "${SONAR_HOST_URL}/api/system/status" || true)"
        if printf '%s' "$estado" | grep -q '"status":"UP"'; then
            echo "SonarQube listo tras ${SECONDS} s."
            return 0
        fi
        sleep "$INTERVALO_S"
    done
    fallar "SonarQube no arrancó en ${SONAR_ESPERA_S} s. Último estado: ${estado:-sin respuesta}"
}

# Cadena aleatoria hexadecimal de 2*N caracteres.
aleatorio() {
    head -c "$1" /dev/urandom | od -An -tx1 | tr -d ' \n'
}

enmascarar() {
    # Solo tiene efecto en GitHub Actions; en local es un eco inofensivo a stderr.
    echo "::add-mask::$1" >&2
}

esperar_arranque

# La política de contraseñas exige mayúsculas, minúsculas, dígitos y un carácter especial.
CLAVE="Ci-$(aleatorio 16)-Aa1"
enmascarar "$CLAVE"
api_post "admin:admin" /api/users/change_password \
    --data-urlencode "login=admin" --data-urlencode "previousPassword=admin" \
    --data-urlencode "password=${CLAVE}" >/dev/null \
    || fallar "no se pudo cambiar la contraseña por defecto (¿el servidor no es nuevo?)"
ADMIN="admin:${CLAVE}"

RESPUESTA="$(api_post "$ADMIN" /api/user_tokens/generate \
    --data-urlencode "name=ci-$(aleatorio 4)" --data-urlencode "type=USER_TOKEN")" \
    || fallar "no se pudo crear el token"
TOKEN="$(printf '%s' "$RESPUESTA" | sed -n 's/.*"token":"\([^"]*\)".*/\1/p')"
[ -n "$TOKEN" ] || fallar "la respuesta no trae token"
enmascarar "$TOKEN"

api_post "$ADMIN" /api/projects/create \
    --data-urlencode "project=${SONAR_PROYECTO}" --data-urlencode "name=${SONAR_NOMBRE_PROYECTO}" >/dev/null \
    || fallar "no se pudo crear el proyecto ${SONAR_PROYECTO}"

# Quality Gate sobre el código completo (ADR-008): el servidor está vacío y no hay código nuevo
# con el que comparar, así que el Quality Gate por defecto («Sonar way») aprobaría siempre.
# Las calificaciones son las del modo MQR, el que trae activo SonarQube Community Build 26.x.
api_post "$ADMIN" /api/qualitygates/create --data-urlencode "name=${GATE}" >/dev/null \
    || fallar "no se pudo crear el Quality Gate ${GATE}"

condicion() {
    api_post "$ADMIN" /api/qualitygates/create_condition --data-urlencode "gateName=${GATE}" \
        --data-urlencode "metric=$1" --data-urlencode "op=$2" --data-urlencode "error=$3" >/dev/null \
        || fallar "no se pudo crear la condición $1 $2 $3"
}
condicion coverage LT "$COBERTURA_MINIMA"                     # cobertura < 80 % (constitución IV)
condicion software_quality_reliability_rating GT 1            # fiabilidad peor que A
condicion software_quality_security_rating GT 1               # seguridad peor que A
condicion software_quality_maintainability_rating GT 1        # mantenibilidad peor que A

api_post "$ADMIN" /api/qualitygates/select \
    --data-urlencode "gateName=${GATE}" --data-urlencode "projectKey=${SONAR_PROYECTO}" >/dev/null \
    || fallar "no se pudo asignar el Quality Gate al proyecto"

# «UP» solo dice que la web responde: el análisis también necesita Elasticsearch y el Compute
# Engine. En local, un análisis lanzado con Elasticsearch aún inestable falló una vez.
esperar_salud() {
    local limite=$((SECONDS + SONAR_ESPERA_S)) salud=""
    while [ "$SECONDS" -lt "$limite" ]; do
        salud="$(curl --silent --max-time 5 --user "$ADMIN" "${SONAR_HOST_URL}/api/system/health" || true)"
        if printf '%s' "$salud" | grep -q '"health":"GREEN"'; then
            return 0
        fi
        sleep "$INTERVALO_S"
    done
    fallar "SonarQube no llegó a salud GREEN en ${SONAR_ESPERA_S} s. Último estado: ${salud:-sin respuesta}"
}
esperar_salud

if [ -n "${GITHUB_ENV:-}" ]; then
    echo "SONAR_TOKEN=${TOKEN}" >>"$GITHUB_ENV"
else
    echo "SONAR_TOKEN=${TOKEN}"
fi
echo "SonarQube preparado: proyecto ${SONAR_PROYECTO} con el Quality Gate ${GATE}."
