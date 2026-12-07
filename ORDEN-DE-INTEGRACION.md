# Orden de integración: cómo revisar y fusionar los PR abiertos y en qué orden sigue Daniel

Para Daniel y su Claude Code. Escrito el 7 de diciembre de 2026, cuando las specs 001, 002, 003 y 005 (Erick) y el adelanto de la 013 (Ricky) estaban terminados y en PR, sin fusionar. Complementa a `CLAUDE.md` y a `plan.md` (secciones 3 y «Flujo de trabajo»).

## 1. Estado de partida

| Orden | PR | Spec | Rama | Base actual | Pruebas | Estado |
|---|---|---|---|---|---|---|
| 1 | [#27](https://github.com/ricardofel/pmbok-gestor-proyectos/pull/27) | 001 Base de la aplicación | `feat/001-base-aplicacion` | `main` | 17 | Listo |
| 2 | [#28](https://github.com/ricardofel/pmbok-gestor-proyectos/pull/28) | 002 Usuarios, roles y auditoría | `feat/002-usuarios-roles-auditoria` | `feat/001-base-aplicacion` | 123 | Listo |
| 3 | [#29](https://github.com/ricardofel/pmbok-gestor-proyectos/pull/29) | 003 Portafolio y motor de fases | `feat/003-portafolio-y-fases` | `feat/002-usuarios-roles-auditoria` | 185 | Listo |
| 4 | [#30](https://github.com/ricardofel/pmbok-gestor-proyectos/pull/30) | 005 CMI básico | `feat/005-cmi-basico` | `feat/003-portafolio-y-fases` | 220 | Listo |
| 5 | [#26](https://github.com/ricardofel/pmbok-gestor-proyectos/pull/26) | 013 Integración y demo | `feat/013-integracion-y-demo` | `feat/005-cmi-basico` | 230 | **Borrador**: no se fusiona todavía |

- **Están apilados:** cada rama contiene las anteriores, así que el diff de cada PR muestra solo su spec.
- **Comprobaciones:** el 7 de diciembre de 2026 las cinco ramas pasaron Pint, Larastan (nivel 6, sin errores) y Pest. La última medición de cobertura (rama de la 005) dio un 98,7 % en total y al menos un 97 % en los Services; la constitución pide un 80 % en Services y Policies.
- **No hay CI de la aplicación** hasta la spec 016: el único workflow es `fidelidad-diagramas.yml`, de `docs/`. Por eso `gh pr checks` dice «no checks» y las comprobaciones se pasan en local (sección 3).
- **El PR que añade este archivo** solo trae este documento y no choca con nada: se puede fusionar en cualquier momento.

## 2. Reglas para fusionar

1. **Orden estricto:** #27 → #28 → #29 → #30. El #26 va el último y solo cuando deje de ser borrador (sección 4).
2. **Siempre merge commit:** `gh pr merge <n> --merge`.
   - Nunca uses `--squash` ni `--rebase`. Las ramas están apiladas: si se aplastan los commits, el PR siguiente vuelve a mostrar los cambios del anterior y aparecen conflictos.
   - Los fusionados hasta ahora (#1 a #3, #24 y #25) también se hicieron con merge commit.
3. **No borres ninguna rama:** nada de `--delete-branch` ni de borrarla a mano. El repositorio tiene desactivado el borrado automático y debe seguir así.
4. **Cambia la base del siguiente PR a `main`** después de cada fusión: `gh pr edit <siguiente> --base main`. Comprueba después que su diff solo trae su spec, con `gh pr diff <siguiente> --name-only`.
5. **Revisión y aprobación:** nadie aprueba su propio PR. Daniel aprueba los de Erick (#27 a #30) y el de Ricky (#26).
6. **Nada directo a `main`:** todo entra por PR.
7. **Si `main` cambió entre medias** y un PR da conflicto, se trae `main` a la rama con `git merge origin/main`, nunca con rebase, y se sube.

## 3. Procedimiento para cada PR (#27, #28, #29 y #30)

```bash
# 1. Leer el PR: qué cambia, criterios, «Cómo probarlo» y lo que queda pendiente
gh pr view <n>
gh pr diff <n> --name-only

# 2. La base debe ser main (si no lo es, falta fusionar el anterior)
gh pr view <n> --json baseRefName -q .baseRefName

# 3. Traer la rama y levantar el entorno
git fetch origin
git switch <rama> && git pull --ff-only
docker compose up -d --build                   # --build: la imagen copia los scripts de arranque, que cambian en la 002
docker compose exec app php artisan migrate    # el arranque ya lo hace desde la 002; no estorba

# 4. Comprobaciones (en local, porque aún no hay CI)
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pest
docker compose exec app vendor/bin/pest --coverage   # ≥ 80 % en app/Services y app/Policies

# 5. Probar a mano: «Cómo probarlo» del PR y specs/<carpeta>/quickstart.md (tabla de abajo)

# 6. Aprobar, fusionar y preparar el siguiente
gh pr review <n> --approve --body "Revisado y probado en local: Pint, Larastan, Pest y quickstart."
gh pr merge <n> --merge
gh pr edit <siguiente> --base main
```

| PR | Qué probar a mano | Guía |
|---|---|---|
| #27 | `docker compose ps` con `app` y `mongodb` en *healthy*, y <http://localhost:8000/estado> con la aplicación y MongoDB en verde | `specs/001-base-aplicacion/quickstart.md` |
| #28 | `docker compose exec app php artisan usuarios:crear-superadmin`, iniciar sesión, dar de alta un usuario (el enlace de contraseña sale en `storage/logs/laravel.log`, ver README), la bitácora y el 403 al abrir un proyecto ajeno | `specs/002-usuarios-roles-auditoria/quickstart.md` |
| #29 | Registrar un proyecto, armar el equipo con un Aprobador, marcar los entregables, proponer y aprobar hasta el Cierre (queda archivado) y configurar las fases | `specs/003-portafolio-y-fases/quickstart.md` |
| #30 | El cuadro de mando del proyecto (gerente) y el del portafolio (Superadmin), con los semáforos y sus motivos | `specs/005-cmi-basico/quickstart.md` |

**Si encuentras un problema:**

- Déjalo en el PR con `gh pr review <n> --request-changes --body "..."` y avisa a Erick.
- Erick lo corrige en esa rama y lo lleva a las de encima con merges hacia arriba.
- No subas commits a ramas de otra persona sin acordarlo.

**Pendientes conocidos, que no bloquean** (detalle en «Revisiones hechas» de cada PR):

- **002:**
  - El correo de alta se envía sin cola: con el SMTP caído, el alta responde 500 aunque el usuario ya se creó. Se arregla al llegar la 015.
  - La expulsión de un usuario desactivado figura en la bitácora como «Cierre de sesión».
  - Los nombres de los campos de la bitácora salen sin traducir.
- **003:** si llegan a la vez dos altas de la misma persona en un proyecto, el índice único las frena con un 500 en vez de un error de validación.

## 4. El PR #26 (spec 013): cuándo y cómo

- **Es el último de la cola y sigue en borrador.** Tiene hecho lo que no depende de nadie:
  - `php artisan demo:reiniciar`, que **borra toda la base** y carga 19 usuarios y 5 proyectos, uno por fase;
  - las pruebas;
  - el README y `GUIA-DE-USO.md`.
- **Le faltan los artefactos de las specs 004 a 009**, más 011, 016 y 018 (`specs/013-integracion-y-demo/tasks.md`, tareas T006 a T020).
- **Al fusionar el #30,** cambia su base: `gh pr edit 26 --base main`. No lo fusiones hasta que Ricky o Erick lo saquen de borrador.
- **Para probarlo ya** con datos completos: en su rama, `docker compose exec app php artisan demo:reiniciar` y entrar con `superadmin@example.com` / `demo-pmbok-2026`. Ojo: borra los datos locales.

## 5. Orden de trabajo de Daniel

Specs de Daniel: 015, 016, 017, 004, 006, 007, 008, 009 y 019.

El orden recomendado es el de las olas de `plan.md` (sección 3.3). Las specs de Daniel van en serie, porque las hace una sola persona, y son el cuello de botella del proyecto. Por eso primero va lo que desbloquea a Erick, que hoy está parado: así su 011, su 018 y su 010 avanzan en paralelo a la cadena de fases. La 017 va antes que las fases para que sus pantallas nazcan con los componentes de la base visual y no haya que rehacerlas.

| Paso | Spec | Issue | Empieza cuando esté fusionado | Desbloquea |
|---|---|---|---|---|
| 0 | Revisar y fusionar #27 → #28 → #29 → #30 | - | ya | todo lo demás |
| 1 | 015 Infraestructura con Docker Compose | [#19](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/19) | #27 | 016, 011 (Erick), 019, correo en cola de la 002 |
| 2 | 016 Workflow de CI | [#20](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/20) | 015 | 011 y 014 (Erick), checks en todos los PR, recorrido de la 013 en CI |
| 3 | 017 Base visual | [#21](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/21) | #27 | 018 (Erick), pantallas de 004 a 009 |
| 4 | 004 Fase de Inicio | [#8](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/8) | #29 | 006 |
| 5 | 006 Planificación y líneas base | [#10](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/10) | 004 | 007 |
| 6 | 007 Ejecución | [#11](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/11) | 006 | 008 |
| 7 | 008 Seguimiento, control y cambios | [#12](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/12) | 007 | 009, 010 (Erick) |
| 8 | 009 Cierre | [#13](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/13) | 008 | 018 completa, 013 |
| 9 | 019 Alertas | [#23](https://github.com/ricardofel/pmbok-gestor-proyectos/issues/23) | 011 (Erick) y 015 | 014 |

- **Mientras esperas una fusión**, adelanta `/speckit-specify`, `/speckit-clarify` y `/speckit-plan` de la spec siguiente, que no necesitan el código de las otras.
- **Si el equipo prefiere arrancar antes la ruta crítica** (`plan.md`, sección 3.5), la 004 solo necesita el #29 fusionado y puede ir antes que 015, 016 y 017.
- **Para cada spec**, como en `CLAUDE.md`:
  - una rama `feat/NNN-nombre` desde `main`, con `SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre`;
  - las pruebas antes que el código;
  - un PR con la plantilla y `Closes #N`.

## 6. Lo que ya existe y deben usar las specs de fase (004 a 009)

**Entregables obligatorios.**

- Al empezar cada fase, el proyecto copia los entregables de la plantilla. El Superadmin puede cambiar la plantilla en «Fases», y el cambio solo afecta a las fases que empiecen después.
- La clave de cada entregable es `Str::slug` de su nombre. Las claves por defecto son estas:

| Fase | Claves |
|---|---|
| Inicio | `acta-de-constitucion`, `registro-de-interesados` |
| Planificación | `plan-del-proyecto`, `registro-de-riesgos`, `matriz-raci`, `lineas-base-aprobadas` |
| Ejecución | `entregables-presentados-al-cliente`, `registro-de-horas-y-costos` |
| Seguimiento y control | `corte-de-valor-ganado`, `solicitudes-de-cambio-resueltas` |
| Cierre | `conformidad-del-cliente`, `lecciones-aprendidas`, `informe-final` |

**Marcar un entregable.**

- Cuando el artefacto queda aprobado (por ejemplo, el acta en la 004), llama a `app(App\Services\Fases::class)->marcarEntregable($autor, $proyecto, 'acta-de-constitucion', true)`.
- No comprueba permisos; eso lo hace la ruta.
- Lanza `ValidationException` (clave `entregables`) en dos casos:
  - si la fase actual no tiene esa clave, porque el Superadmin la quitó de la plantilla;
  - si el proyecto no está «En curso», porque espera aprobación o está archivado.

  Cada spec decide qué hacer en esos casos.

**No toques los campos de fases del proyecto.**

- `fases`, `estado` y `fase_actual` de `Proyecto` solo se cambian a través de `Fases`.
- `Fases` guarda con condición sobre un contador `version`, para no pisar cambios concurrentes.
- Los artefactos de cada fase van en sus propias colecciones, con `proyecto_id`.

**Autorización.**

- Rutas del gerente: `->can('update', 'proyecto')`.
- Rutas del Aprobador: `->can('aprobar', 'proyecto')`.
- Rutas de lectura: `->can('view', 'proyecto')`.
- Las Policies ya niegan `update` y `aprobar` en proyectos archivados y al Superadmin. Los ejemplos están en `routes/web.php`.

**Bitácora.**

- `App\Services\Auditoria::registrar(AccionAuditoria::X, 'entidad', $id, $antes, $despues, $autor)`.
- Las acciones nuevas se añaden al enum `AccionAuditoria`, con su texto en `etiqueta()`.

**Services sin sesión.** Como `Fases`, reciben el `Usuario` que actúa como parámetro y no leen `auth()`: el seeder de la demo (013) los llama sin sesión.

**Pruebas.**

- `tests/TestCase.php` vacía la base antes de cada prueba, plantillas incluidas. Los ayudantes disponibles:
  - `plantillaDeFase(Fase::Inicio, ['Acta de constitución', 'Registro de interesados'])`;
  - `Proyecto::factory()->enFase(Fase::Planificacion, ['Plan del proyecto' => false])`, `->conEntregables([...])` y `->archivado()`;
  - `Usuario::factory()->gerente()`, `->superadmin()` y `->inactivo()`;
  - `Membresia::factory()->aprobador()` y `->miembro()`;
  - `iniciarComoSuperadmin()`.
- En Pest se usan variables locales, no `$this`.
- Para los días, `CarbonImmutable::setTestNow(...)`.

**Indicadores (008 y 010).**

- `App\Services\Indicadores::deProyecto()` devuelve una lista `indicadores`. Cada elemento tiene `clave`, `nombre`, `valor`, `amarillo`, `rojo` y `semaforo`, y la salud del proyecto es el peor semáforo.
- Los umbrales están en `config/indicadores.php`. Si falta uno, se lanza una excepción con un mensaje claro.
- Ojo: `semaforo()` supone que **más es peor**. Para CPI y SPI, donde menos es peor, hace falta una comparación inversa. Si la 008 añade sus indicadores ahí (así lo propone el #30), que no use `semaforo()` tal cual.

**Vistas.**

- Hoy los estilos están en `resources/views/partials/estilos.blade.php`, con CSS simple: la imagen no tiene Node.
- La 017 trae Tailwind y Vite, y puede sustituir `cmi/_barras.blade.php` y `cmi/_semaforo.blade.php` por sus componentes, con Chart.js.
- Las pruebas comprueban textos visibles (`assertSeeText`): conserva los textos.
- El semáforo debe seguir con forma y texto, no solo color, por WCAG.

**Demo (013).** Cuando se fusione cada spec de fase, su artefacto se añade a `database/seeders/Demo/ProyectosDemo.php` y a `tests/Feature/Recorrido/CicloDeVidaCompletoTest.php` (rama del #26). No hace falta que lo haga Daniel. Pero si cada spec deja una factory de su artefacto, la integración es inmediata.
