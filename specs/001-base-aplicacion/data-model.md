# Modelo de datos: Base de la aplicación (spec 001)

Esta spec no crea colecciones ni índices. Solo define la conexión y un objeto de valor que no se guarda.

## Conexión

| Clave | Desarrollo | Pruebas |
|---|---|---|
| Conexión por defecto | `mongodb` | `mongodb` |
| Servidor | `mongodb://mongodb:27017` (servicio de Compose) | el mismo |
| Base de datos | `pmbok` | `pmbok_test` (`phpunit.xml`) |
| Tiempo de selección de servidor | 2000 ms (`MONGODB_TIMEOUT_MS`) | 2000 ms |

## EstadoDelSistema (objeto de valor, no persistente)

| Campo | Tipo | Significado |
|---|---|---|
| `baseDeDatosDisponible` | booleano | `true` si MongoDB respondió al `ping` |
| `comprobadoEn` | fecha y hora inmutable | momento de la comprobación |

Reglas:
- Se calcula de nuevo en cada petición (FR-005); nunca se guarda ni se cachea.
- `funcionaTodo()` es `true` solo si la base de datos está disponible.
- `codigoHttp()` devuelve 200 si funciona todo y 503 si no (FR-006).

## Qué se embebe, qué se referencia e índices

No aplica todavía. El modelo `User` existe solo como base para la spec 002, sin campos ni índices propios; la primera colección con índices llega con 002.
