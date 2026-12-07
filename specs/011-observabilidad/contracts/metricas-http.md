# Contrato: `GET /metrics`

| | |
|---|---|
| Ruta | `GET /metrics`, nombre `metricas` |
| Middlewares | ninguno de sesión, cookies ni CSRF (como `/estado`); no la registra el middleware de métricas |
| Quién llega | Prometheus desde la red de contenedores (`app:8080`) y el equipo local por el puerto publicado |
| Acceso | solo IP dentro de `config('metricas.redes_permitidas')`; la IP es `REMOTE_ADDR` (la app no confía en proxies) |

## Respuestas

| Caso | Código | Cuerpo |
|---|---|---|
| IP permitida | 200 | Formato de texto de Prometheus; `Content-Type: text/plain; version=0.0.4` |
| IP fuera de las redes permitidas | 404 | La página de «no encontrado» de la app |
| Falla el almacén de métricas | 503 | Texto breve; el detalle queda en el registro de la app |

## Contenido (ejemplo)

```text
# HELP pmbok_http_duracion_segundos Duración de las peticiones HTTP atendidas por la aplicación
# TYPE pmbok_http_duracion_segundos histogram
pmbok_http_duracion_segundos_bucket{metodo="GET",ruta="/proyectos/{proyecto}",codigo="200",le="0.1"} 41
...
pmbok_http_duracion_segundos_count{metodo="GET",ruta="/proyectos/{proyecto}",codigo="200"} 57
# HELP pmbok_http_memoria_pico_bytes Memoria máxima reservada por el proceso durante cada petición
# TYPE pmbok_http_memoria_pico_bytes histogram
pmbok_http_memoria_pico_bytes_bucket{ruta="/proyectos/{proyecto}",le="4194304"} 57
...
```

Garantías (FR-006):

- ninguna etiqueta contiene identificadores de MongoDB, correos, nombres ni direcciones concretas;
- `ruta` es siempre un patrón de `routes/web.php` o `sin-ruta`;
- `metodo` es uno de los métodos estándar u `OTRO`.

## Recolección

`docker/prometheus/prometheus.yml` (spec 015) ya define el job `app` con `metrics_path: /metrics` y el objetivo `app:8080`, cada 15 s. Esta spec no lo cambia: con la ruta en marcha, el objetivo pasa de caído (rojo) a en marcha.
