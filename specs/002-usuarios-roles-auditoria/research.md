# Investigación y decisiones: Usuarios, roles, aislamiento y auditoría

## R1. Autenticación

- **Decisión**: guard `web` de sesión de Laravel con controladores y vistas propios, sin starter kit (decisión D1 del plan). Se entra con `correo` y contraseña (`Auth::attempt(['correo' => ..., 'password' => ..., 'activo' => true])`). La limitación de intentos va en `IniciarSesionRequest` con `RateLimiter`: clave `correo|ip`, 5 intentos, 60 s. Al entrar, `session()->regenerate()`; al salir, `invalidate()` y `regenerateToken()`.
- **Por qué**: el guard de sesión cubre FR-001 a FR-005 sin dependencias (RS-08). Incluir `activo => true` en las credenciales hace que un usuario desactivado reciba el mismo error genérico (FR-003) sin una comprobación aparte.
- **Alternativas descartadas**: Laravel Breeze o Fortify (añaden vistas en inglés, Tailwind ya compilado y rutas que no se usan); Sanctum (no hay API).

## R2. Recuperación de contraseña

- **Decisión**: el *password broker* de Laravel con su repositorio de tokens en base de datos, sobre la conexión `mongodb` (colección `password_reset_tokens`). `expire` 60 min y `throttle` 60 s en `config/auth.php`. Notificación propia en español (`EnlaceDeContrasena`), con el enlace a `contrasena.restablecer`. Las credenciales del broker incluyen `activo => true`, así que un usuario desactivado no recibe nada.
- **Comprobado**: en el contenedor, un token creado con el broker existe al momento y deja de existir con el reloj adelantado 61 minutos; `created_at` vuelve como fecha de Carbon, que es lo que espera el repositorio.
- **Por qué**: el broker ya resuelve un solo uso, la anulación de los enlaces anteriores y la caducidad (FR-008) y guarda el token con un resumen, no en claro.
- **Alternativas descartadas**: tokens propios en la colección de usuarios (reimplementar lo que hace el broker); enlaces firmados sin estado (no se pueden anular tras el uso).

## R3. Modelo de usuario

- **Decisión**: `App\Models\User` pasa a `App\Models\Usuario`, colección `usuarios`, con los campos de la arquitectura en español (`nombre`, `correo`, `rol`, `activo`) más `password`. Extiende `MongoDB\Laravel\Auth\User`. Para el broker y las notificaciones: `getEmailForPasswordReset()` y `routeNotificationForMail()` devuelven `correo`. El correo se guarda en minúsculas y sin espacios (mutador), y se normaliza igual en los Form Requests (casos límite de la spec).
- **Por qué**: ADR-002 nombra la colección `usuarios` y el índice único en `correo`; los nombres del dominio van en español (constitución).
- **Alternativas descartadas**: mantener `User` con `name` y `email` (dos vocabularios para lo mismo en el código y en la base de datos).

## R4. Roles y Policies

- **Decisión**: enumerados `Rol` (`superadmin`, `administrador`) y `RolProyecto` (`aprobador`, `miembro`), guardados como texto. `ProyectoPolicy` con `view`, `update` y `aprobar` según la matriz de [contracts/rutas-y-permisos.md](contracts/rutas-y-permisos.md), sin `before()`. `UsuarioPolicy` y `RegistroAuditoriaPolicy` para lo global. Laravel descubre las Policies por convención (`App\Policies\{Modelo}Policy`).
- **Por qué**: ADR-003 (opción A). Sin `before()`, el Superadmin no hereda permisos de escritura por accidente (`DE-01`).
- **Alternativas descartadas**: Gates sueltos en un proveedor (la regla por proyecto queda lejos del modelo y se prueba peor); un paquete de roles y permisos (dependencia y modelo de datos que ADR-003 no pide).

## R5. Servicio de auditoría

- **Decisión**: `App\Services\Auditoria` con `registrar(AccionAuditoria $accion, string $entidad, ?string $entidadId, ?array $valorAnterior, ?array $valorNuevo, ?Usuario $autor)` y `consultar(array $filtros): LengthAwarePaginator`. El autor por omisión es el usuario con sesión; sin sesión (consola), «Sistema» (`usuario_id` nulo). El modelo `RegistroAuditoria` no tiene `updated_at` y lanza una excepción si se intenta actualizar o borrar un registro guardado (FR-026). Los inicios y cierres de sesión y el restablecimiento de contraseña se registran con un *listener* de los eventos `Login`, `Logout` y `PasswordReset` de Laravel.
- **Valores**: `GestionDeUsuarios` decide qué campos se registran (`nombre`, `correo`, `rol`, `activo`): la contraseña nunca entra (FR-024).
- **Por qué**: un solo punto de registro que usan todas las specs (componente `svc-auditoria`); los eventos de autenticación ya los lanza Laravel.

## R6. Índices de MongoDB

- **Decisión**: migraciones de `laravel-mongodb` que crean las colecciones y los índices de ADR-002 (`usuarios.correo` único; `membresias` `{proyecto_id, usuario_id}` único y `usuario_id`; `proyectos.gerente_id`; `auditoria` `fecha`, `usuario_id` y `{entidad, entidad_id}`; `password_reset_tokens.email` y un índice TTL de 1 h en `created_at`). El script de arranque del contenedor ejecuta `php artisan migrate --force` después de generar la clave.
- **Por qué**: ADR-002 pide documentar y crear los índices; con migraciones se crean igual en cada equipo, en las pruebas y en el CI. El índice único es la última defensa contra dos altas simultáneas con el mismo correo.

## R7. Base de datos en las pruebas

- **Decisión**: un trait `Tests\Concerns\VaciaLaBaseDeDatos` para las pruebas de `Feature`: la primera vez en cada archivo ejecuta `migrate:fresh` (colecciones e índices) y antes de cada prueba vacía todas las colecciones menos `migrations` (`deleteMany`, que conserva los índices). Se niega a actuar si la base de datos no es `pmbok_test`.
- **Por qué**: `RefreshDatabase` envuelve cada prueba en una transacción, y MongoDB sin replica set no las admite (`P-09`); `migrate:fresh` en cada prueba es más lento.

## R8. Escrituras de varios documentos

- **Decisión**: sin transacciones (`P-09` sigue abierto). Cada operación guarda primero el usuario y después su registro de auditoría. Si falla el segundo, el error llega a la persona y queda en el registro de la aplicación.
- **Por qué**: una transacción necesita convertir MongoDB en replica set, que es una decisión de arquitectura pendiente; el riesgo (un cambio sin su registro) es bajo en local y queda documentado.

## R9. Primer Superadmin

- **Decisión**: comando `php artisan usuarios:crear-superadmin`, que pide nombre, correo y contraseña (oculta y confirmada) y admite `--nombre` y `--correo`. El alta queda en la bitácora con autor «Sistema».
- **Por qué**: sin él, nadie puede entrar en un sistema vacío; los datos de demostración son de la spec 013.

## R10. Pantallas

- **Decisión**: vistas Blade con dos layouts mínimos (`app` con la navegación según el rol y `invitado` para el acceso), CSS propio en línea como la página de estado y sin JavaScript. Paginación con una vista parcial propia («Anterior», «Siguiente», «Página X de Y»). Traducciones en `lang/es/` (`auth`, `passwords` y `validation`, con los nombres de los campos) y una página 403 en español.
- **Por qué**: la spec 017 trae el layout, el tema y los componentes; aquí basta con pantallas claras, en español y accesibles que 017 pueda sustituir sin tocar controladores.

## R11. Pantalla de inicio y dirección principal

- **Decisión**: `GET /inicio` muestra el nombre y los accesos según el rol; `GET /` redirige a `inicio`. La prueba de la spec 001 que esperaba `/` → `/estado` cambia en consecuencia (FR-008 de 001 decía «mientras no exista otra pantalla»).
- **Por qué**: la persona necesita un lugar al que llegar tras entrar; las specs 003 y 005 lo sustituyen por el portafolio y el cuadro de mando.

## R12. Usuarios desactivados con sesión abierta

- **Decisión**: middleware `AsegurarUsuarioActivo` (alias `activo`) en todas las rutas con sesión: si el usuario ya no está activo, cierra su sesión y lo lleva al inicio de sesión con un aviso.
- **Por qué**: FR-006; el guard de sesión no vuelve a comprobar `activo` después de entrar.
