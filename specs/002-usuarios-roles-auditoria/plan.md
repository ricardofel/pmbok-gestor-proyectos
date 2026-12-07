# Plan de implementación: Usuarios, roles, aislamiento y auditoría

**Rama**: `feat/002-usuarios-roles-auditoria` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/002-usuarios-roles-auditoria/spec.md` y ficha 002 de `plan.md` (sección 7.2).

## Resumen

Inicio y cierre de sesión con el guard de sesión de Laravel y controladores propios (sin starter kit, decisión D1 del plan); recuperación de contraseña con el *password broker* de Laravel sobre MongoDB; gestión de usuarios por el Superadmin; Policies por proyecto con la matriz de ADR-003; y la bitácora (`svc-auditoria`) con su pantalla de consulta. El modelo `User` del esqueleto pasa a ser `Usuario` (colección `usuarios`, campos en español). Proyecto y membresía entran en su forma mínima para autorizar; la spec 003 los completa.

## Contexto técnico

**Lenguaje/versión**: PHP 8.4.28

**Dependencias principales**: Laravel 13.45 (sesión, *password broker*, Policies, Form Requests, notificaciones), `mongodb/laravel-mongodb` 5.12.2. Ninguna dependencia nueva.

**Almacenamiento**: MongoDB 8.0.38. Colecciones nuevas: `usuarios`, `membresias`, `proyectos` (mínima), `auditoria` y `password_reset_tokens`, con los índices de ADR-002 creados por migraciones ([data-model.md](data-model.md))

**Pruebas**: Pest 5.4; base de datos `pmbok_test` vaciada antes de cada prueba (research R7)

**Plataforma**: el entorno de la spec 001 (Docker Compose, `app` y `mongodb`)

**Tipo de proyecto**: aplicación web MVC con renderizado en el servidor (Blade)

**Objetivos de rendimiento**: pantallas en menos de 1 s en local; una consulta de membresía por autorización, cubierta por el índice `{proyecto_id, usuario_id}`

**Restricciones**: sin internet en la demo (correo al registro de la aplicación hasta la spec 015); sin secretos en el repositorio; ninguna contraseña ni token en la bitácora ni en los registros

**Escala/alcance**: 8 pantallas, 3 Policies, 2 Services, 4 modelos, 1 comando de consola

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Roles del dominio Interesados y Equipo: gerente, Aprobador (sponsor) y Miembro (`DE-01` a `DE-03`). | Cumple |
| II. Aislamiento y mínimo privilegio | `ProyectoPolicy` con la matriz de ADR-003, sin `before()` que dé todo al Superadmin; 403 probado para el gerente ajeno; gestión de usuarios y bitácora solo para el Superadmin; mensajes de error que no revelan cuentas. | Cumple |
| III. Trazabilidad | Service `Auditoria` con autor, acción, registro, fecha y valores anterior y nuevo; bitácora sin edición ni borrado; sin contraseñas ni tokens. | Cumple |
| IV. Test-first | Pruebas de Policies, Services y rutas antes del código (`tasks.md`); Services y Policies al 100 % de cobertura como objetivo (mínimo 80 %). | Cumple |
| V. Calidad continua | Pint, Larastan nivel 6 y Pest en verde. | Cumple |
| VI. Usabilidad y presentación | Pantallas en español, errores junto a cada campo, formularios usables con teclado y etiquetas asociadas. Estilo mínimo hasta la spec 017. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests para validar, Policies para autorizar, Services con la lógica. Sin dependencias nuevas. | Cumple |
| VIII. Specs pequeñas | Proyecto y membresía en su forma mínima; sin alta de proyectos ni asignación de membresías (003) ni estilo común (017). | Cumple |
| Restricciones técnicas | Las de la spec 001. Transacciones multidocumento sin decidir (`P-09`): esta spec escribe un documento y después su registro de auditoría (research R8). | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/002-usuarios-roles-auditoria/
├── spec.md
├── plan.md               # este archivo
├── research.md           # decisiones R1 a R12
├── data-model.md         # colecciones, campos, índices y enumerados
├── quickstart.md         # escenarios para validar a mano
├── contracts/
│   └── rutas-y-permisos.md
├── checklists/
│   └── requirements.md
└── tasks.md
```

### Código fuente (raíz del repositorio)

```text
app/
├── Console/Commands/CrearSuperadmin.php        # usuarios:crear-superadmin
├── Enums/
│   ├── AccionAuditoria.php
│   ├── Rol.php                                 # superadmin, administrador
│   └── RolProyecto.php                         # aprobador, miembro
├── Http/
│   ├── Controllers/
│   │   ├── Auth/SesionController.php
│   │   ├── Auth/RecuperacionContrasenaController.php
│   │   ├── Auth/RestablecimientoContrasenaController.php
│   │   ├── AuditoriaController.php
│   │   ├── InicioController.php
│   │   ├── ProyectoController.php              # solo show
│   │   └── UsuarioController.php
│   ├── Middleware/AsegurarUsuarioActivo.php
│   └── Requests/
│       ├── Concerns/{NormalizaElCorreo,ValidaLosDatosDelUsuario}.php
│       ├── Auth/IniciarSesionRequest.php
│       ├── Auth/EnviarEnlaceRequest.php
│       ├── Auth/RestablecerContrasenaRequest.php
│       ├── FiltrarAuditoriaRequest.php
│       ├── GuardarUsuarioRequest.php
│       └── ActualizarUsuarioRequest.php
├── Listeners/RegistrarSesionEnBitacora.php
├── Models/
│   ├── Membresia.php
│   ├── Proyecto.php
│   ├── RegistroAuditoria.php
│   └── Usuario.php                             # sustituye a User.php
├── Notifications/EnlaceDeContrasena.php
├── Policies/
│   ├── ProyectoPolicy.php
│   ├── RegistroAuditoriaPolicy.php
│   └── UsuarioPolicy.php
└── Services/
    ├── Auditoria.php
    ├── GestionDeUsuarios.php
    ├── RecuperacionDeContrasena.php             # broker de Laravel y límite de un envío por minuto
    └── Sesion.php                              # cierre de sesión (botón y usuario desactivado)
database/
├── factories/{Usuario,Proyecto,Membresia}Factory.php
└── migrations/                                  # índices de MongoDB
lang/es/{auth,passwords,validation}.php
resources/views/
├── layouts/{app,invitado}.blade.php
├── auth/{iniciar-sesion,recuperar-contrasena,restablecer-contrasena}.blade.php
├── usuarios/{index,crear,editar,_campos}.blade.php
├── auditoria/index.blade.php
├── proyectos/show.blade.php
├── inicio.blade.php
├── errors/403.blade.php
└── partials/paginacion.blade.php
tests/
├── Concerns/VaciaLaBaseDeDatos.php
└── Feature/{Auth,Usuarios,Auditoria,Proyectos,Policies}/...
```

**Decisión de estructura**: la estándar de Laravel que fijó la spec 001. Las pruebas de rutas van en `tests/Feature` por historia y las de Policies, que no necesitan HTTP, en `tests/Feature/Policies` (usan la base de datos para las membresías).

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
