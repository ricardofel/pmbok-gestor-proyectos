# Modelo de datos: Usuarios, roles, aislamiento y auditoría

Sigue ADR-002 (qué se referencia y qué índices) y ADR-003 (roles). Todas las colecciones están en la base de datos `pmbok` (`pmbok_test` en las pruebas). Los identificadores (`_id`) son `ObjectId`; las referencias entre colecciones (`*_id`) se guardan como el texto del `ObjectId`, que es como los devuelve `laravel-mongodb`.

## Usuario · colección `usuarios` · modelo `App\Models\Usuario`

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre` | texto | obligatorio, máximo 120 caracteres |
| `correo` | texto | obligatorio, correo válido, máximo 254, **único**; se guarda en minúsculas y sin espacios |
| `password` | texto | resumen (`bcrypt`) de la contraseña: mínimo 8 caracteres y confirmada al elegirla; nunca se muestra ni se audita |
| `rol` | texto o nulo | `superadmin` o `administrador` (enumerado `Rol`); nulo si solo entra por membresías |
| `activo` | booleano | `true` al darlo de alta; `false` tras la baja |
| `remember_token` | texto o nulo | lo usa Laravel; no se ofrece «recordarme» |
| `created_at`, `updated_at` | fecha | automáticas |

Índices: `correo` único.

Reglas de negocio:
- Etiqueta en pantalla de `Rol`: `superadmin` → «Superadmin»; `administrador` → «Gerente de proyecto».
- Un Superadmin no puede cambiar su propio `rol` ni su `activo` (FR-016).
- La baja pone `activo = false`; nunca se borra un usuario.

## Proyecto (mínimo) · colección `proyectos` · modelo `App\Models\Proyecto`

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre` | texto | obligatorio |
| `gerente_id` | texto | `_id` de un usuario con rol `administrador` |
| `created_at`, `updated_at` | fecha | automáticas |

Índices: `gerente_id`. La spec 003 añade el resto de campos (fases embebidas, estado, archivado) y los índices `fase_actual` y `estado`.

## Membresía · colección `membresias` · modelo `App\Models\Membresia`

| Campo | Tipo | Reglas |
|---|---|---|
| `proyecto_id` | texto | `_id` del proyecto |
| `usuario_id` | texto | `_id` del usuario |
| `rol` | texto | `aprobador` o `miembro` (enumerado `RolProyecto`) |
| `desde` | fecha | cuándo empieza la membresía |

Índices: `{proyecto_id, usuario_id}` único (un papel por persona y proyecto); `usuario_id` («mis proyectos»). En esta spec solo se lee; la crea la spec 003.

## Registro de auditoría · colección `auditoria` · modelo `App\Models\RegistroAuditoria`

| Campo | Tipo | Reglas |
|---|---|---|
| `usuario_id` | texto o nulo | autor; nulo si lo hizo el sistema (consola) |
| `accion` | texto | valor del enumerado `AccionAuditoria` |
| `entidad` | texto | tipo del registro afectado: `usuario` en esta spec |
| `entidad_id` | texto o nulo | `_id` del registro afectado |
| `fecha` | fecha | momento de la acción (UTC en la base de datos; se muestra en `America/Guayaquil`) |
| `valor_anterior` | objeto o nulo | campos que cambian, con su valor antes |
| `valor_nuevo` | objeto o nulo | los mismos campos, con su valor después |

Índices: `fecha`; `usuario_id`; `{entidad, entidad_id}`. Sin `created_at` ni `updated_at` (la fecha es `fecha`).

Reglas:
- Inmutable: el modelo rechaza actualizar o borrar un registro guardado; la aplicación no ofrece ninguna ruta para hacerlo.
- Nunca contiene contraseñas, sus resúmenes ni tokens (FR-024).

Enumerado `AccionAuditoria` (esta spec): `alta`, `edicion`, `cambio_rol`, `baja`, `reactivacion`, `inicio_sesion`, `cierre_sesion`, `restablecimiento_contrasena`. Cada caso tiene su etiqueta en español para la pantalla. Las specs siguientes añaden los suyos.

## Tokens de recuperación · colección `password_reset_tokens`

La gestiona el *password broker* de Laravel (research R2): `email` (el correo del usuario), `token` (resumen, nunca en claro) y `created_at`. Índices: `email`; TTL de 3600 s en `created_at`, para que MongoDB borre solos los caducados.

## Relaciones

- `Proyecto.gerente_id` → `Usuario` (un gerente tiene 0..* proyectos).
- `Membresia` → `Usuario` y → `Proyecto` (N:M con papel).
- `RegistroAuditoria.usuario_id` → `Usuario` (0..1: el sistema no es un usuario).
