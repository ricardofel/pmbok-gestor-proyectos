# Contrato: rutas y permisos

Lo que la spec 002 garantiza a las demás specs: las rutas, quién puede usarlas y la matriz de permisos por proyecto. Las specs siguientes protegen sus rutas con estas reglas (`$this->authorize(...)` o `->can(...)`), no con comprobaciones propias.

## Rutas

Todas usan el grupo de middleware `web` (sesión y protección contra falsificación de peticiones). «Sesión» quiere decir `auth` más `activo` (un usuario desactivado pierde la sesión en su siguiente petición).

| Método y ruta | Nombre | Acceso | Respuesta |
|---|---|---|---|
| `GET /` | — | cualquiera | redirige a `inicio` (que pide sesión si no la hay) |
| `GET /estado` | `estado` | cualquiera | página de estado de la spec 001, sin cambios |
| `GET /iniciar-sesion` | `sesion.crear` | sin sesión (`guest`) | formulario; con sesión, redirige a `inicio` |
| `POST /iniciar-sesion` | `sesion.guardar` | sin sesión | correcto: renueva la sesión y redirige a `inicio` (o a la página que se pidió); incorrecto: vuelve con el error genérico en `correo`; 5 fallos por minuto con el mismo correo e IP: error de espera |
| `POST /cerrar-sesion` | `sesion.cerrar` | sesión | invalida la sesión y redirige a `sesion.crear` |
| `GET /recuperar-contrasena` | `contrasena.solicitar` | sin sesión | formulario del correo |
| `POST /recuperar-contrasena` | `contrasena.enviar` | sin sesión | siempre el mismo mensaje de «si el correo tiene cuenta, te hemos enviado un enlace»; un envío por minuto y correo |
| `GET /restablecer-contrasena/{token}?correo=` | `contrasena.restablecer` | sin sesión | formulario de la contraseña nueva |
| `POST /restablecer-contrasena` | `contrasena.actualizar` | sin sesión | correcto: cambia la contraseña y redirige a `sesion.crear` con un aviso; enlace caducado, usado o ajeno: vuelve con el error en `correo` |
| `GET /inicio` | `inicio` | sesión | pantalla de inicio provisional (nombre y accesos según el rol) |
| `GET /usuarios` | `usuarios.index` | Superadmin | lista de usuarios |
| `GET /usuarios/crear` | `usuarios.create` | Superadmin | formulario de alta |
| `POST /usuarios` | `usuarios.store` | Superadmin | crea, envía el enlace y redirige a `usuarios.index` con un aviso |
| `GET /usuarios/{usuario}/editar` | `usuarios.edit` | Superadmin | formulario de edición |
| `PUT /usuarios/{usuario}` | `usuarios.update` | Superadmin | guarda y redirige a `usuarios.index` |
| `POST /usuarios/{usuario}/desactivar` | `usuarios.desactivar` | Superadmin, no sobre sí mismo | da de baja y redirige a `usuarios.index` |
| `POST /usuarios/{usuario}/reactivar` | `usuarios.reactivar` | Superadmin | reactiva y redirige a `usuarios.index` |
| `GET /bitacora` | `auditoria.index` | Superadmin | bitácora filtrable (`autor`, `accion`, `entidad`, `desde`, `hasta`, `page`), 25 por página |
| `GET /proyectos/{proyecto}` | `proyectos.show` | `can:view,proyecto` | ficha mínima del proyecto (la spec 003 la completa) |

Respuestas comunes: sin sesión en una ruta con sesión → redirige a `sesion.crear`; sin permiso → 403; `{usuario}` o `{proyecto}` que no existe o con formato no válido → 404; token de formulario ausente o caducado → 419.

## Matriz de permisos por proyecto (`ProyectoPolicy`, ADR-003)

| Papel del usuario en el proyecto | `view` | `update` (gestionar) | `aprobar` |
|---|---|---|---|
| Superadmin (rol global) | sí | no | no |
| Gerente asignado (`proyecto.gerente_id`) | sí | sí | no (FR-019) |
| Gerente de otro proyecto, sin membresía | no | no | no |
| Membresía Aprobador | sí | no | sí |
| Membresía Miembro | sí | no | no |
| Sin rol global ni membresía | no | no | no |

Reglas:
- No hay `before()` que dé todo al Superadmin: es de solo lectura (`DE-01`).
- Las habilidades se suman: un gerente asignado con además una membresía de Aprobador en su propio proyecto sigue sin poder aprobar (no se aprueba lo que uno propone).
- La spec 007 añadirá la habilidad de actualizar las tareas propias (Miembro, `DE-03`); las specs 004, 006 y 009 usan `update` para proponer y `aprobar` para aprobar.
- Los listados (portafolio, «mis proyectos») filtran por `gerente_id` o por membresía en su consulta: una Policy no filtra colecciones (ADR-003, consecuencias).

## Permisos globales

| Habilidad | Quién | Dónde |
|---|---|---|
| `viewAny`, `create`, `update` de `Usuario` | Superadmin | `UsuarioPolicy` |
| `desactivar` de `Usuario` | Superadmin, sobre otro usuario | `UsuarioPolicy` |
| `cambiarRol` de `Usuario` | Superadmin, sobre otro usuario (FR-016) | `UsuarioPolicy`; el formulario no ofrece el rol al editarse a uno mismo |
| `reactivar` de `Usuario` | Superadmin | `UsuarioPolicy` |
| `viewAny` de `RegistroAuditoria` | Superadmin | `RegistroAuditoriaPolicy` |

## Bitácora: acciones de esta spec

| `accion` | Cuándo | `entidad` | `valor_anterior` → `valor_nuevo` |
|---|---|---|---|
| `alta` | alta de usuario (pantalla o comando) | `usuario` | `null` → `{nombre, correo, rol, activo}` |
| `edicion` | cambio de nombre o correo | `usuario` | campos que cambian, antes → después |
| `cambio_rol` | cambio del rol global | `usuario` | `{rol}` → `{rol}` |
| `baja` | desactivación | `usuario` | `{activo: true}` → `{activo: false}` |
| `reactivacion` | reactivación | `usuario` | `{activo: false}` → `{activo: true}` |
| `inicio_sesion` | inicio de sesión correcto | `usuario` | `null` → `null` |
| `cierre_sesion` | cierre de sesión | `usuario` | `null` → `null` |
| `restablecimiento_contrasena` | contraseña cambiada con un enlace | `usuario` | `null` → `null` (nunca la contraseña) |

Las specs siguientes añaden sus acciones al enumerado `AccionAuditoria` y registran con `Auditoria::registrar(...)` (ver [data-model.md](../data-model.md)).
