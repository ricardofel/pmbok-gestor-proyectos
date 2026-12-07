#!/usr/bin/env bash
# Entorno temporal de rendimiento (spec 011, research R8; contracts/carga-y-medicion.md):
# docker-compose.yml + docker-compose.ci.yml bajo el proyecto pmbok-ci. Igual en local y en CI.
#   arrancar  construye la app (con el UID y el GID actuales en Linux), levanta app, mongodb,
#             prometheus, grafana y renderizador esperando a que estén sanos, cachea la
#             configuración (php artisan optimize) y carga los datos de la prueba. Si algo no
#             arranca, muestra el estado y el registro del servicio que falló y sale con error.
#   bajar     elimina los contenedores y los volúmenes del entorno. Nunca falla.
#
# Variables: PROMETHEUS_PORT (19090), GRAFANA_PORT (13000), GRAFANA_USUARIO y GRAFANA_CLAVE
#            (admin/admin: el entorno solo escucha en 127.0.0.1 y dura lo que la ejecución),
#            ENTORNO_ESPERA_S (300).
# Requiere: bash y docker con Compose 2.24 o superior.
set -euo pipefail

PROYECTO="pmbok-ci"
SERVICIOS=(app mongodb prometheus grafana renderizador)
ESPERA_S="${ENTORNO_ESPERA_S:-300}"
LINEAS_DE_REGISTRO=40

export PROMETHEUS_PORT="${PROMETHEUS_PORT:-19090}"
export GRAFANA_PORT="${GRAFANA_PORT:-13000}"
export GRAFANA_ADMIN_USER="${GRAFANA_USUARIO:-admin}"
export GRAFANA_ADMIN_PASSWORD="${GRAFANA_CLAVE:-admin}"
export MSYS_NO_PATHCONV=1
# Token entre Grafana y su renderizador: aleatorio en cada ejecución (Grafana 13 rechaza el de
# por defecto). Solo circula por la red interna del proyecto.
RENDERIZADOR_TOKEN="${RENDERIZADOR_TOKEN:-$(od -An -tx1 -N16 /dev/urandom | tr -d ' \n')}"
export RENDERIZADOR_TOKEN

fallar() {
    echo "::error::entorno-rendimiento: $*" >&2
    exit 1
}

compose() {
    docker compose -p "$PROYECTO" -f docker-compose.yml -f docker-compose.ci.yml "$@"
}

diagnostico() {
    echo "Estado del entorno temporal:" >&2
    compose ps --all >&2 || true
    local servicio estado
    for servicio in "${SERVICIOS[@]}"; do
        estado="$(compose ps --all --format '{{.State}} {{.Health}}' "$servicio" 2> /dev/null || true)"
        case "$estado" in
            "running healthy" | "running ") ;;
            *)
                echo "--- Últimas líneas del registro de ${servicio} (${estado:-sin contenedor}):" >&2
                compose logs --no-color --tail "$LINEAS_DE_REGISTRO" "$servicio" >&2 || true
                ;;
        esac
    done
}

arrancar() {
    # En Linux (el runner), la app escribe en el código montado con el usuario de quien lo lanza.
    if [ "$(uname -s)" = "Linux" ]; then
        USER_ID="$(id -u)"
        GROUP_ID="$(id -g)"
        export USER_ID GROUP_ID
    fi

    # Sin restos de una ejecución anterior: cada medición empieza con los datos vacíos.
    compose down --volumes --remove-orphans > /dev/null 2>&1 || true

    echo "Construyendo la imagen de la app del entorno temporal..."
    compose build app || fallar "no se pudo construir la imagen de la app."

    echo "Levantando ${SERVICIOS[*]} (máximo ${ESPERA_S} s)..."
    if ! compose up --detach --wait --wait-timeout "$ESPERA_S" "${SERVICIOS[@]}"; then
        diagnostico
        fallar "el entorno temporal no quedó sano en ${ESPERA_S} s."
    fi

    compose exec -T app php artisan optimize --no-interaction \
        || fallar "no se pudo cachear la configuración de la app."
    compose exec -T app php artisan db:seed --class=DatosDeCargaSeeder --force --no-interaction \
        || fallar "no se pudieron cargar los datos de la prueba."

    echo "Entorno temporal listo: Prometheus en http://127.0.0.1:${PROMETHEUS_PORT} y Grafana en http://127.0.0.1:${GRAFANA_PORT}."
}

bajar() {
    compose down --volumes --remove-orphans || true
}

cd "$(dirname "${BASH_SOURCE[0]}")/../.."

case "${1:-}" in
    arrancar) arrancar ;;
    bajar) bajar ;;
    *)
        echo "Uso: $0 arrancar|bajar" >&2
        exit 2
        ;;
esac
