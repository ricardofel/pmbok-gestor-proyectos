---
description: "Tareas de la spec 002: usuarios, roles, aislamiento y auditoría"
---

# Tareas: Usuarios, roles, aislamiento y auditoría

**Entrada**: documentos de diseño de `specs/002-usuarios-roles-auditoria/`

**Requisitos previos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-y-permisos.md](contracts/rutas-y-permisos.md), [quickstart.md](quickstart.md)

**Pruebas**: obligatorias y primero (constitución, principio IV): cada prueba se escribe y se ve fallar antes del código que la hace pasar.

**Organización**: por historia de usuario de la spec.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (otro archivo, sin dependencias pendientes)
- **[Historia]**: US1 a US5 de `spec.md`

---

## Fase 1: Preparación

- [x] T001 Crear los enumerados `app/Enums/Rol.php`, `app/Enums/RolProyecto.php` y `app/Enums/AccionAuditoria.php` con sus etiquetas en español (data-model.md `Usuario.rol`, `Membresia.rol`, `RegistroAuditoria.accion`)
- [x] T002 [P] Crear las traducciones `lang/es/auth.php`, `lang/es/passwords.php` y `lang/es/validation.php` con los nombres de los campos (research R10)
- [x] T003 [P] Crear el trait `tests/Concerns/VaciaLaBaseDeDatos.php` y usarlo en `tests/Pest.php` para `Feature`, con la protección de `pmbok_test` (research R7)

## Fase 2: Base común (bloquea las historias)

- [x] T004 Sustituir `app/Models/User.php` por `app/Models/Usuario.php` (colección `usuarios`, campos de data-model.md `Usuario.*`, mutador del correo, `getEmailForPasswordReset` y `routeNotificationForMail`) y `database/factories/UserFactory.php` por `UsuarioFactory.php` con los estados `superadmin`, `gerente` e `inactivo`; apuntar `config/auth.php` a `Usuario` con `expire` 60 y `throttle` 60 (research R2, R3)
- [x] T005 [P] Crear `app/Models/Proyecto.php` y `app/Models/Membresia.php` con sus factorías (data-model.md `Proyecto.*`, `Membresia.*`)
- [x] T006 [P] Crear `app/Models/RegistroAuditoria.php` inmutable, sin `updated_at` (data-model.md `RegistroAuditoria.*`)
- [x] T007 Crear las migraciones de índices de `database/migrations/` (research R6) y añadir `php artisan migrate --force` a `docker/app/entrypoint.d/20-preparar-laravel.sh`
- [x] T008 Prueba de `Auditoria` en `tests/Feature/Auditoria/ServicioAuditoriaTest.php`: autor con sesión y «Sistema», valores, inmutabilidad (debe fallar)
- [x] T009 Implementar `app/Services/Auditoria.php` (`registrar`) hasta que T008 pase
- [x] T010 Layouts mínimos `resources/views/layouts/app.blade.php` e `invitado.blade.php`, `resources/views/errors/403.blade.php` y `resources/views/partials/paginacion.blade.php` (research R10)

**Punto de control**: modelos, índices, auditoría y pantallas base listos.

---

## Fase 3: Historia 1 - Iniciar y cerrar sesión (P1) 🎯 MVP

**Objetivo**: entrar y salir con correo y contraseña; nada interno sin sesión.

**Prueba independiente**: escenario 2 de quickstart.md.

### Pruebas (antes del código)

- [x] T011 [P] [US1] `tests/Feature/Auth/IniciarSesionTest.php`: entrada correcta con registro `inicio_sesion` y sesión renovada; mismo error para correo inexistente, contraseña incorrecta y usuario inactivo; correo con mayúsculas y espacios; bloqueo tras 5 fallos; páginas internas redirigen a `sesion.crear`; `guest` redirige a `inicio`
- [x] T012 [P] [US1] `tests/Feature/Auth/CerrarSesionTest.php`: cierre con registro `cierre_sesion` y sesión invalidada; usuario desactivado con sesión abierta pierde la sesión (FR-006)
- [x] T013 [P] [US1] `tests/Feature/InicioTest.php`: muestra el nombre y los accesos según el rol; `/` redirige a `inicio` (sustituye la prueba de 001 que esperaba `/estado`)

### Implementación

- [x] T014 [US1] `app/Http/Requests/Auth/IniciarSesionRequest.php` con la limitación de intentos y `app/Http/Controllers/Auth/SesionController.php` (research R1)
- [x] T015 [US1] `app/Http/Middleware/AsegurarUsuarioActivo.php` con alias `activo`, redirecciones de `auth` y `guest` en `bootstrap/app.php` (research R12)
- [x] T016 [US1] `app/Listeners/RegistrarSesionEnBitacora.php` para `Login`, `Logout` y `PasswordReset` (research R5)
- [x] T017 [US1] `app/Http/Controllers/InicioController.php`, vistas `auth/iniciar-sesion.blade.php` e `inicio.blade.php` y rutas de `routes/web.php` (contrato)
- [x] T018 [P] [US1] Comando `app/Console/Commands/CrearSuperadmin.php` con su prueba `tests/Feature/Usuarios/CrearSuperadminTest.php` escrita antes (research R9)

**Punto de control**: se entra, se sale y el primer Superadmin se crea desde la consola.

---

## Fase 4: Historia 2 - Aislamiento entre proyectos (P1)

**Objetivo**: matriz de ADR-003 con Policies y 403 para el gerente ajeno.

**Prueba independiente**: escenario 5 de quickstart.md.

### Pruebas (antes del código)

- [x] T019 [P] [US2] `tests/Feature/Policies/ProyectoPolicyTest.php`: cada papel de la matriz (Superadmin, gerente asignado, gerente ajeno, Aprobador, Miembro, sin relación, gerente con membresía de Aprobador en su proyecto) por cada habilidad (`view`, `update`, `aprobar`) (SC-002)
- [x] T020 [P] [US2] `tests/Feature/Proyectos/VerProyectoTest.php`: el gerente ajeno recibe 403 sin datos; el asignado, el Aprobador, el Miembro y el Superadmin lo ven; proyecto inexistente o id no válido, 404; sin sesión, a `sesion.crear`

### Implementación

- [x] T021 [US2] `app/Policies/ProyectoPolicy.php` (contrato, matriz)
- [x] T022 [US2] `app/Http/Controllers/ProyectoController.php` (`show`), vista `proyectos/show.blade.php` y ruta `proyectos.show` con `can:view,proyecto`

**Punto de control**: aislamiento probado; las specs siguientes autorizan con esta Policy.

---

## Fase 5: Historia 3 - Gestión de usuarios (P1)

**Objetivo**: alta, edición, cambio de rol, baja y reactivación por el Superadmin, auditadas.

**Prueba independiente**: escenarios 3 y 4 de quickstart.md.

### Pruebas (antes del código)

- [x] T023 [P] [US3] `tests/Feature/Policies/UsuarioPolicyTest.php`: solo el Superadmin; no puede desactivarse a sí mismo
- [x] T024 [P] [US3] `tests/Feature/Usuarios/GestionDeUsuariosTest.php` (Service): alta con enlace enviado y registro `alta`; edición y `cambio_rol` con valores anterior y nuevo; `baja` y `reactivacion`; nunca la contraseña en los valores; el Superadmin no cambia su rol ni se da de baja
- [x] T025 [P] [US3] `tests/Feature/Usuarios/PantallasUsuariosTest.php`: lista, alta, edición, baja y reactivación por HTTP; correo duplicado (también con mayúsculas) con error en el campo; 403 para quien no es Superadmin

### Implementación

- [x] T026 [US3] `app/Policies/UsuarioPolicy.php`
- [x] T027 [US3] `app/Services/GestionDeUsuarios.php` y `app/Notifications/EnlaceDeContrasena.php`
- [x] T028 [US3] `app/Http/Requests/GuardarUsuarioRequest.php` y `ActualizarUsuarioRequest.php`
- [x] T029 [US3] `app/Http/Controllers/UsuarioController.php`, vistas `usuarios/*.blade.php` y rutas `usuarios.*`

**Punto de control**: la aceptación «alta, baja y cambio de rol en la bitácora con valor anterior y nuevo» está probada.

---

## Fase 6: Historia 4 - Recuperar la contraseña (P2)

**Objetivo**: enlace por correo que caduca a los 60 minutos y sirve una vez.

**Prueba independiente**: escenario 3 de quickstart.md.

### Pruebas (antes del código)

- [x] T030 [P] [US4] `tests/Feature/Auth/RecuperarContrasenaTest.php`: envío al usuario activo; misma respuesta y sin envío para correo inexistente o inactivo; un envío por minuto; restablecimiento correcto con registro `restablecimiento_contrasena` y entrada con la nueva; enlace caducado a los 61 minutos; enlace usado dos veces; contraseña corta o sin confirmar

### Implementación

- [x] T031 [US4] `app/Http/Requests/Auth/EnviarEnlaceRequest.php`, `RestablecerContrasenaRequest.php` y los controladores `RecuperacionContrasenaController` y `RestablecimientoContrasenaController`
- [x] T032 [US4] Vistas `auth/recuperar-contrasena.blade.php` y `auth/restablecer-contrasena.blade.php` y rutas `contrasena.*`

---

## Fase 7: Historia 5 - Consultar la bitácora (P2)

**Objetivo**: bitácora filtrable solo para el Superadmin.

**Prueba independiente**: escenario 6 de quickstart.md.

### Pruebas (antes del código)

- [x] T033 [P] [US5] `tests/Feature/Auditoria/ConsultarBitacoraTest.php`: orden de más reciente a más antigua; filtros por autor, acción, entidad y fechas, combinados; fecha final anterior a la inicial con error; paginación de 25; «Sistema» como autor; 403 para quien no es Superadmin; sin rutas de edición ni borrado; ningún registro con contraseña o token tras todo el flujo (SC-006)

### Implementación

- [x] T034 [US5] `app/Policies/RegistroAuditoriaPolicy.php`, `Auditoria::consultar` y `app/Http/Requests/FiltrarAuditoriaRequest.php`
- [x] T035 [US5] `app/Http/Controllers/AuditoriaController.php`, vista `auditoria/index.blade.php` y ruta `auditoria.index`

---

## Fase 8: Cierre

- [x] T036 Pint, Larastan y Pest en verde; cobertura de Services y Policies (objetivo 100 %, mínimo 80 %)
- [x] T037 [P] `README.md` (primer Superadmin y correo en el registro) y `CLAUDE.md`; sección 10 de `plan.md` (filas `autenticacion`, `policies`, `form-requests`, `svc-auditoria`)
- [x] T038 Recorrer [quickstart.md](quickstart.md) en el navegador y anotar el resultado en el PR

---

## Dependencias y orden

- **Fase 1** → **Fase 2** → historias.
- **Historia 1** necesita la Fase 2 (auditoría y modelos).
- **Historia 2** necesita la Fase 2; es independiente de la 1 en las Policies, pero sus pruebas HTTP inician sesión.
- **Historia 3** necesita las Historias 1 (sesión) y la Fase 2; la notificación la reutiliza la Historia 4.
- **Historia 4** necesita la notificación de la Historia 3.
- **Historia 5** necesita la Fase 2; se valora mejor tras las Historias 1 y 3, que generan registros.

### Paralelo

```text
# Pruebas de la Historia 1, a la vez:
T011 tests/Feature/Auth/IniciarSesionTest.php
T012 tests/Feature/Auth/CerrarSesionTest.php
T013 tests/Feature/InicioTest.php
```

## Estrategia

1. MVP: Fases 1 y 2 y la Historia 1 (entrar y salir, con bitácora).
2. Historia 2: el aislamiento que usan todas las specs siguientes.
3. Historia 3: gestión de usuarios y la aceptación de la bitácora.
4. Historias 4 y 5.
5. Cierre: documentación y validación completa.
