# Contrato: panel «Rendimiento de la aplicación»

| | |
|---|---|
| Archivo | `docker/grafana/dashboards/rendimiento.json` |
| uid | `pmbok-rendimiento` (lo usan la captura de CI y los enlaces) |
| Carpeta | «PMBOK» (proveedor `pmbok` de la 015, `docker/grafana/provisioning/dashboards/pmbok.yml`) |
| Fuente de datos | uid `prometheus` (aprovisionada por la 015) |
| Rango por defecto | últimos 15 minutos, refresco cada 10 s, zona horaria del navegador |
| Edición | no se guarda desde la interfaz (`allowUiUpdates: false` en la 015): el cambio se hace en el JSON |

## Gráficas (cuadrícula 2×2, leyenda con media y máximo)

| # | Título | Unidad | Consulta |
|---|---|---|---|
| 1 | Latencia p95 | segundos (`s`) | `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_duracion_segundos_bucket[$__rate_interval])))` |
| 2 | Tasa de errores (5xx) | porcentaje (`percent`) | `100 * sum(rate(pmbok_http_duracion_segundos_count{codigo=~"5.."}[$__rate_interval])) / sum(rate(pmbok_http_duracion_segundos_count[$__rate_interval])) or vector(0)` |
| 3 | Peticiones por segundo | `reqps` | `sum(rate(pmbok_http_duracion_segundos_count[$__rate_interval]))` |
| 4 | Memoria por petición (p95) | bytes (`bytes`) | `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_memoria_pico_bytes_bucket[$__rate_interval])))` |

Los títulos, las descripciones y las unidades están en español. La misma definición sirve en local y en el entorno temporal de CI (RQ-10).

## Captura en CI

`GET {GRAFANA}/render/d/pmbok-rendimiento/rendimiento?orgId=1&from={inicio_ms}&to={fin_ms}&width=1600&height=900&tz=UTC&kiosk`, con autenticación básica de desarrollo. Devuelve un PNG (`image/png`).
