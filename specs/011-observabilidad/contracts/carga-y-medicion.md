# Contrato: carga y medición

Tres scripts. Funcionan igual en local (Git Bash en Windows, macOS, Linux) y en el runner (FR-021). Todos escriben debajo de `coverage/` (ya está en `.gitignore`).

## `.github/scripts/entorno-rendimiento.sh arrancar|bajar`

Entorno temporal: `docker compose -p pmbok-ci -f docker-compose.yml -f docker-compose.ci.yml`.

| Orden | Hace | Sale con error si |
|---|---|---|
| `arrancar` | Construye la imagen con el UID y el GID actuales, `up -d --wait --wait-timeout 300` de `app mongodb prometheus grafana renderizador`, `php artisan optimize` y `db:seed --class=DatosDeCargaSeeder --force` | algún servicio no queda sano en 5 min (imprime `docker compose ps` y las últimas líneas del registro del que falló) |
| `bajar` | `down -v --remove-orphans` | nunca: se usa con `if: always()` |

| Variable | Por defecto | |
|---|---|---|
| `PROMETHEUS_PORT` | `19090` | puerto local de Prometheus del entorno temporal |
| `GRAFANA_PORT` | `13000` | puerto local de Grafana del entorno temporal |

## `.github/scripts/prueba-carga.sh`

Carga con k6 contra un proyecto de Compose ya arrancado.

| Variable | Por defecto | |
|---|---|---|
| `PROYECTO_COMPOSE` | `pmbok-gestor-proyectos` (el entorno local) | en CI, `pmbok-ci` |
| `CARGA_USUARIOS` | `10` | usuarios virtuales |
| `CARGA_DURACION` | `60s` | duración del escenario |
| `CARGA_CORREO`, `CARGA_CLAVE` | los del seeder | credenciales del usuario de la carga |

Pasos:
1. ejecuta el seeder en el contenedor `app` del proyecto (idempotente);
2. escribe `inicio` en `coverage/rendimiento/ventana.json`;
3. `docker run --rm --network <proyecto>_default --user <uid>:<gid> grafana/k6:2.4.0 run /scripts/carga.js`, contra `http://app:8080`;
4. escribe `fin`.

Sale con el código de k6: distinto de 0 si el guion falla o si no se pudo iniciar sesión (umbral `checks{paso:inicio_sesion}` `rate==1`).

Deja `coverage/rendimiento/ventana.json` y `coverage/rendimiento/k6-resumen.json` (formato en [data-model.md](../data-model.md)).

## `.github/scripts/rendimiento_ci.py medir`

| Variable | Por defecto |
|---|---|
| `PROMETHEUS_URL` | `http://127.0.0.1:19090` |
| `GRAFANA_URL` | `http://127.0.0.1:13000` |
| `GRAFANA_USUARIO`, `GRAFANA_CLAVE` | `admin`, `admin` (las de desarrollo de la 015) |

Pasos:
1. espera una muestra de `up{job="app"}` posterior a `fin` (60 s como máximo; un fallo puntual de Prometheus no corta la espera);
2. hace las consultas instantáneas en `inicio` y en el momento de esa muestra (la primera que incluye todo lo que envió k6) y calcula las métricas;
3. pide la captura (3 intentos de 60 s);
4. escribe `coverage/informe/rendimiento.json` y `coverage/rendimiento/panel-rendimiento.png`.

Sale con 0 si tiene las 4 métricas y la captura. Si no, sale con 1, deja `rendimiento.json` con `estado: "error"` y el `motivo`, y escribe un `::error::` para GitHub.

## `docker/k6/carga.js`

| Elemento | Valor |
|---|---|
| Escenario | `constant-vus`, `CARGA_USUARIOS` usuarios, `CARGA_DURACION` |
| Primera iteración de cada usuario | `GET /iniciar-sesion`, lee `_token`, `POST /iniciar-sesion` y comprueba que termina en `/inicio` |
| Cada iteración | `GET /inicio`, `/proyectos`, `/proyectos/{id}`, `/proyectos/{id}/cmi`, `/cmi` y `/estado`, con 1 s de pausa; el `{id}` sale de los enlaces de `/proyectos` |
| Umbrales | solo `checks{paso:inicio_sesion}`: `rate==1` |
| Salida | `handleSummary`: `/resultados/k6-resumen.json` y un resumen breve por pantalla |
