# Contrato: página de estado

## `GET /estado` (ruta con nombre `estado`)

Pública: no requiere sesión. Comprueba la base de datos en cada petición.

| Caso | Código | Cabeceras | Contenido (HTML, `lang="es"`) |
|---|---|---|---|
| MongoDB responde al `ping` | `200 OK` | `Cache-Control` incluye `no-store` | Título «Estado del sistema», nombre de la aplicación, «Aplicación: en funcionamiento», «Base de datos: conectada», resumen «Todo funciona» y la hora de la comprobación |
| MongoDB no responde | `503 Service Unavailable` | `Cache-Control` incluye `no-store` | «Aplicación: en funcionamiento», «Base de datos: no disponible», resumen «Servicio degradado» y la hora de la comprobación |

En los dos casos la respuesta **no** contiene la cadena de conexión (`mongodb://…`), el nombre del servidor, contraseñas, mensajes de excepción ni trazas (FR-007). El estado se expresa con texto, no solo con color.

## `GET /`

Redirige (`302`) a `/estado` mientras no exista otra pantalla (FR-008). La spec 002 o la 017 cambiarán este destino.

## `GET /up`

Comprobación de vida de Laravel (sin base de datos). Se mantiene para los *healthchecks* de contenedores; no forma parte de la spec.
