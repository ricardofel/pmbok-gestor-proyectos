# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL, Arquitectura de Software): gestor de proyectos de software según el PMBOK 7, con Laravel (MVC), MongoDB, Blade y Tailwind, CI con SonarQube, y Prometheus y Grafana, desarrollado con SDD y Spec Kit. Equipo: Ricardo Espinosa, Erick Rodas y Daniel Campoverde.

- **Hecho:** la arquitectura completa en `docs/`. Comprende las decisiones (`decisiones-arquitectonicas.md`), la especificación (`arquitectura.json`), los 35 diagramas UML 4+1 en draw.io con sus PNG y los generadores en Python que los producen (`docs/herramientas/`).
- **Hecho (spec 000):** Spec Kit 1.4.8 inicializado para Claude Code y la constitución ratificada en `.specify/memory/constitution.md`.
- **Hecho (spec 001):** la base de la aplicación: Laravel 13 (PHP 8.4, PHP-FPM con Nginx) y MongoDB 8.0 en Docker Compose, la página de estado (`/estado`) y Pint, Larastan y Pest en el contenedor. Cómo arrancar y los comandos: `README.md`.
- **Hecho (spec 002):** usuarios, roles y auditoría: sesión con límite de intentos, recuperación de contraseña, gestión de usuarios por el Superadmin, `ProyectoPolicy` con la matriz de ADR-003 (las specs siguientes autorizan con `update` y `aprobar`), `Auditoria::registrar` para la bitácora y el comando `usuarios:crear-superadmin`.
- **Hecho (spec 003):** portafolio con filtros, equipo del proyecto (Aprobadores y Miembros) y motor de fases: `App\Services\Fases` propone, aprueba y rechaza el avance, y las specs de fase marcan sus entregables obligatorios con `marcarEntregable($autor, $proyecto, 'clave', true)`. Las fases van embebidas en `proyectos.fases` y los entregables por defecto de cada fase están en `plantillas_fase` (contrato en `specs/003-portafolio-y-fases/contracts/`).
- **Hecho (spec 005):** CMI básico. `App\Services\Indicadores` calcula al vuelo el CMI de proyecto (gerente asignado y Superadmin, habilidad `verCmi`) y el de portafolio (Gate `ver-cmi-portafolio`); los umbrales por defecto están en `config/indicadores.php`, que la 010 hará configurables.
- **Hecho (spec 011):** observabilidad. El middleware `RegistrarMetricas` mide cada petición con `App\Services\Metricas` (Prometheus en APCu; en las pruebas, en memoria) y `GET /metrics` las expone solo a la red interna (`config/metricas.php`). El panel «Rendimiento de la aplicación» está en `docker/grafana/dashboards/rendimiento.json`. La carga con k6 (`docker/k6/carga.js`, `.github/scripts/prueba-carga.sh`) usa `DatosDeCargaSeeder`. En cada PR, el CI levanta un entorno temporal (`docker-compose.ci.yml`, `entorno-rendimiento.sh`), mide con `rendimiento_ci.py` y añade la sección de rendimiento al comentario de `informe_ci.py`. Los scripts de Python se prueban con `python -m unittest discover -s .github/scripts/tests`.
- **Hecho (spec 015):** infraestructura local en `docker-compose.yml` con SonarQube, Prometheus, Grafana (fuente Prometheus y carpeta «PMBOK» aprovisionadas) y Mailpit.
- **Hecho (spec 016):** workflow de CI (`.github/workflows/ci.yml`) con Pint, Larastan, Pest con cobertura, SonarQube efímero con Quality Gate y comentario automático en el PR.
- **Hecho (spec 017):** base visual común: layout (`<x-layout>`), navegación por rol (`App\View\Components\Navegacion`), tema único en `resources/css/tema.css` (Tailwind v4 con Vite y fuente local, sin CDN), componentes reutilizables en `resources/views/components/` (contrato en `specs/017-base-visual/contracts/componentes.md`), páginas de error, `/muestra` en local y todas las vistas existentes migradas. Compilar en el equipo: `npm ci && npm run build`.
- **Hecho (spec 020):** modelo de datos de las fases. Los modelos de Inicio a Cierre ya existen en `app/Models` (`LineaBase`, `Tarea`, `RegistroHoras`, `Incidente`, `Entregable`, `SolicitudCambio`, `Riesgo`, `LeccionAprendida` y `CorteValorGanado`), con sus colecciones e índices, sus fábricas y los campos embebidos de `Proyecto` (`acta`, `interesados`, `plan` e `informe_final`). El contrato para las specs de fase está en `specs/020-modelo-de-datos/data-model.md`: no crees otros modelos ni otros formatos para estos datos.
- **Hecho (spec 004):** fase de Inicio y Planificación: `App\Services\InicioDelProyecto` (acta de constitución, aprobación del Aprobador, interesados y matriz 2×2) y `App\Services\PlanificacionDelProyecto` (enfoque, comunicaciones, criterios, RACI, riesgos con severidad y líneas base iniciales de alcance, cronograma y costo con aprobación e inmutabilidad), conectados a los entregables obligatorios de ambas fases.
- **Hecho (spec 007, que absorbe la 008):** Ejecución y Seguimiento y control, en `/proyectos/{id}/ejecucion` y `/proyectos/{id}/seguimiento`. Solo el gerente asignado registra, solo en esas dos fases y nunca en un proyecto archivado (`App\Services\FaseDeTrabajo`); el equipo y el Superadmin consultan. Servicios: `Tareas` (Kanban, horas y costos), `EntregasAlCliente` (presentación y conformidad), `IncidentesYRiesgos`, `ValorGanado` (un corte al día; umbrales de CPI y SPI en `config/indicadores.php`) y `ControlDeCambios`, con `ContenidoDeLineaBase` para el contenido en texto, una fila por línea y campos separados por punto y coma. Al aprobar un cambio nace la versión siguiente de la línea base. Cada servicio marca solo el entregable obligatorio de su fase. Rutas y permisos: `specs/007-ejecucion-y-seguimiento/contracts/rutas-y-permisos.md`.
- **Hecho (spec 009):** fase de Cierre: `App\Services\CierreDelProyecto` (conformidad formal de entregables sin cambios pendientes, lecciones aprendidas con consulta entre proyectos, informe final frente a las líneas base y EVM, y archivo en solo lectura).
- **Hecho (spec 010, recortada):** CMI completo reducido. `App\Services\CuadroDeMando` añade al CMI de proyecto las 4 perspectivas del Balanced Scorecard con los datos de las fases (CPI, SPI, EAC, VAC, entregables, incidentes, cambios, riesgos altos y lecciones) y al del portafolio el ranking de salud y el presupuesto frente al ejecutado; los dos se exportan a PDF con la impresión del navegador. Los umbrales siguen en `config/indicadores.php` (sin CU-06 ni tendencias): `specs/010-cmi-completo/spec.md`.
- **Hecho (spec 013):** datos de demostración y entrega. `php artisan demo:reiniciar [--force]` borra la base y siembra la demo (`DemoSeeder`: 19 usuarios y 5 proyectos, uno por fase, llevados con los Services reales y con líneas base, tareas, entregables, riesgos, valor ganado y lecciones en los de Ejecución, Seguimiento y Cierre). Cómo usarla: README («Datos de demostración») y `GUIA-DE-USO.md` (una sección por rol).
- **Pendiente:** nada del recorte de `plan.md` (sección 3.7). Fuera del recorte quedan la configuración de umbrales por el Superadmin (CU-06), las tendencias del CMI y la exportación a Excel. Actualiza este archivo cuando cambie algo de lo de abajo.

## Comandos

Todo corre en Docker; el equipo solo necesita Docker y git.

```bash
docker compose up -d                                  # arrancar (app en http://localhost:8000)
docker compose exec app vendor/bin/pint --test        # formato (sin --test, lo corrige)
docker compose exec app vendor/bin/phpstan analyse    # Larastan, nivel 6
docker compose exec app vendor/bin/pest               # pruebas (base de datos pmbok_test)
docker compose exec app vendor/bin/pest --filter=X    # una prueba
docker compose exec app vendor/bin/pest --coverage    # cobertura (PCOV)
docker compose exec app php artisan …                 # Artisan
```

- MongoDB es la única base de datos (`mongodb/laravel-mongodb`): no hay migraciones SQL; los modelos extienden `MongoDB\Laravel\Eloquent\Model` (o `MongoDB\Laravel\Auth\User`).
- `vendor/` vive en el volumen `app-vendor`, no en la carpeta del proyecto (rendimiento en Windows y macOS).
- Código: `declare(strict_types=1)` en `app/`, controladores delgados y la lógica en `app/Services/`, pruebas antes que el código (constitución, principio de test-first).
- Pruebas: `RefreshDatabase` no sirve (MongoDB sin replica set no tiene transacciones); `tests/TestCase.php` usa el trait `VaciaLaBaseDeDatos`, que vacía `pmbok_test` antes de cada prueba. PHPStan analiza también `tests/`: en Pest usa variables locales y helpers de `tests/Pest.php` (por ejemplo `iniciarComoSuperadmin()`), no `$this->propiedad`.
- Cada cambio que deba quedar en la bitácora se registra con `App\Services\Auditoria::registrar(...)`; las acciones nuevas se añaden al enumerado `AccionAuditoria`.

## Diagramas: el JSON manda (skill drawio-uml)

- `docs/arquitectura.json` es la única fuente de verdad, junto con `docs/decisiones-arquitectonicas.md`. Los diagramas lo siguen al pie de la letra: ni una forma, relación o texto que el JSON no tenga.
- Los `.drawio` y los PNG se generan con `python docs/herramientas/construir.py`. Nunca se editan a mano.
- Si un diagrama no coincide con el JSON, se corrige el JSON (si el cambio es correcto, y también el md) o el generador, y se reconstruye.
- `construir.py` comprueba la fidelidad (`docs/herramientas/libreria/fidelidad.py`). Un PR de documentación debe dejar 0 FALLO y 0 AVISO.
- La librería `docs/herramientas/libreria/` no se toca a mano. Se actualiza con la skill drawio-uml: `nuevo_proyecto.py actualizar docs`.

## Flujo de trabajo

Detalle en `plan.md` (sección "Flujo de trabajo"). En resumen:

- Una rama por spec: `feat/<id-de-la-spec>-<descripcion-corta>`, por ejemplo `feat/004-fase-inicio`.
- Commits claros en español.
- Un PR por spec, con descripción y criterios de aceptación marcados.
- Checks de GitHub Actions en verde antes de fusionar. Para ver los resultados: `gh pr checks <número>`, `gh run list --branch <rama>`, `gh run watch <id>` (en vivo) y `gh run view <id> --log-failed` (solo lo que falló).
- Revisión de al menos otra persona antes de fusionar. Nadie sube directo a `main`: se fusiona solo por PR.
- El trabajo se ordena por niveles y dependencias, no por fechas (`plan.md`, sección 3).

## Reglas para docs/ y los diagramas

- `docs/` solo se modifica en PRs de documentación.
- Nadie regenera los diagramas salvo que su spec cambie la arquitectura (`docs/arquitectura.json` o `docs/decisiones-arquitectonicas.md`).
- Si hay un conflicto en un PNG de `docs/img/`, no se fusiona a mano: se resuelve ejecutando `python docs/herramientas/construir.py`.

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

Las skills `speckit-*` son de Spec Kit 1.4.8 y no las gestiona el CLI `skills`: las instala y actualiza `specify` (`specify init --here --force --integration claude --script py`, ver `plan.md` sección 2). La constitución del proyecto está en `.specify/memory/constitution.md`. Al crear una spec con `/speckit-specify`, indica la carpeta (`SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre`) para que coincida con el id de la ficha, y crea antes la rama `feat/NNN-nombre`.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
