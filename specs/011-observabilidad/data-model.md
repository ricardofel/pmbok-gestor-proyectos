# Modelo de datos: Observabilidad (spec 011)

No hay colecciones nuevas en MongoDB. Los datos son series de Prometheus (en APCu dentro de la app) y archivos JSON que deja la cadena de CI.

## Métricas de la aplicación

Espacio de nombres: `pmbok` (`config('metricas.espacio')`). Tipo: histograma (Prometheus genera `_bucket`, `_sum` y `_count`).

| Métrica | Etiquetas | Unidad | Cubos |
|---|---|---|---|
| `pmbok_http_duracion_segundos` | `metodo`, `ruta`, `codigo` | segundos | 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10 |
| `pmbok_http_memoria_pico_bytes` | `ruta` | bytes | 0,5, 1, 1,5, 2, 2,5, 3, 4, 6, 8, 16, 32, 64, 128 MiB (en bytes) |

Valores de las etiquetas (conjuntos cerrados, FR-006 y R13):

- `metodo`: `GET`, `HEAD`, `POST`, `PUT`, `PATCH`, `DELETE`, `OPTIONS`; cualquier otro, `OTRO`.
- `ruta`: el patrón de la ruta con barra inicial (`/proyectos/{proyecto}`, `/estado`, `/`); `sin-ruta` si no hubo coincidencia. La ruta `metricas` no se registra (FR-007).
- `codigo`: el código HTTP de la respuesta (`200`, `302`, `404`, `419`, `500`…).

Derivadas que usan el panel y el comentario:

- **Peticiones**: `pmbok_http_duracion_segundos_count`.
- **Errores**: las de `codigo` `5xx`. **Tasa de errores** = errores / peticiones × 100.
- **Latencia p95**: cuantil 0,95 de los cubos de duración.
- **Memoria p95**: cuantil 0,95 de los cubos de memoria.

Reglas:

- Un fallo al registrar no cambia la respuesta (FR-008); deja un aviso en el registro.
- Los contadores viven en APCu y vuelven a cero al reiniciar la app.

## Configuración (`config/metricas.php`)

| Clave | Variable | Por defecto | Uso |
|---|---|---|---|
| `almacen` | `METRICAS_ALMACEN` | `apcu` | `apcu` (APCng) o `memoria` (InMemory, pruebas). Sin APCu activo, cae a `memoria`. |
| `redes_permitidas` | `METRICAS_REDES_PERMITIDAS` | `127.0.0.0/8,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7` | Redes que pueden leer `/metrics` (FR-005). |
| `espacio` | - | `pmbok` | Prefijo de las métricas. |
| `cubos_duracion`, `cubos_memoria` | - | ver arriba | Cubos de los histogramas. |

## Datos de la carga (`DatosDeCargaSeeder`)

| Elemento | Valor | Cómo se crea |
|---|---|---|
| Usuario de la carga | Superadmin `CARGA_CORREO` (por defecto `carga@pmbok.test`), contraseña `CARGA_CLAVE` | `GestionDeUsuarios::crearSuperadmin` |
| Gerente | `gerente.carga@pmbok.test` | `GestionDeUsuarios::darDeAlta` con rol `Administrador` |
| Proyectos | 5, «Proyecto de carga 1» a «Proyecto de carga 5» | `Portafolio::registrar` |

Es idempotente: si el usuario de la carga existe, no hace nada. Solo corre en los entornos de `config('metricas.carga.entornos')` (`local`, `testing` y `ci`); en cualquier otro, `production` incluido, se niega, porque su contraseña es conocida.

## Archivos de la cadena de CI

### `coverage/rendimiento/ventana.json` (lo escribe `prueba-carga.sh`)

```json
{ "inicio": 1796672000.12, "fin": 1796672071.48, "usuarios": 10, "duracion_s": 60 }
```

`inicio` y `fin` son segundos Unix justo antes y justo después de k6 (la imagen ya descargada, para que la descarga no cuente). `duracion_s` es la configurada; queda en `null` si no es un número simple de segundos, minutos u horas (por ejemplo `1m30s`).

### `coverage/rendimiento/k6-resumen.json` (lo escribe k6 con `handleSummary`)

El JSON de resumen de k6. Se usan `metrics.http_reqs.values.count`, `metrics.http_reqs.values.rate`, `metrics.http_req_duration.values["p(95)"]`, `metrics.http_req_failed.values.rate` y `state.testRunDurationMs`.

### `coverage/informe/rendimiento.json` (lo escribe `rendimiento_ci.py medir`)

```json
{
  "estado": "ok",
  "motivo": null,
  "ventana": { "inicio": 1796672000.12, "fin": 1796672071.48, "duracion_s": 71.4, "usuarios": 10 },
  "metricas": {
    "peticiones": 3912,
    "errores": 0,
    "tasa_errores_pct": 0.0,
    "peticiones_por_segundo": 54.8,
    "latencia_p95_ms": 182.4,
    "memoria_p95_mib": 6.1
  },
  "k6": { "peticiones": 3912, "latencia_p95_ms": 175.0, "fallidas_pct": 0.0 },
  "diferencia_recuento_pct": 0.0,
  "captura": "coverage/rendimiento/panel-rendimiento.png"
}
```

- `estado`: `ok` o `error`; con `error`, `motivo` dice qué falló («Prometheus no respondió», «sin muestras después de la carga», «no se pudo generar la captura») y las métricas que falten van en `null`.
- `diferencia_recuento_pct` = |peticiones − k6.peticiones| / k6.peticiones × 100 (SC-002).
- `captura` es `null` si no se generó.

### `coverage/rendimiento/panel-rendimiento.png`

La captura del panel `pmbok-rendimiento` entre `inicio` y `fin` (1600×900, UTC). Se adjunta como artefacto `panel-rendimiento`.
