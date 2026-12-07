# Plan de implementación: Base de la aplicación

**Rama**: `feat/001-base-aplicacion` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/001-base-aplicacion/spec.md` y ficha 001 de `plan.md` (sección 7.2).

## Resumen

Esqueleto ejecutable del sistema: un proyecto Laravel 13 sobre PHP 8.4 (PHP-FPM con Nginx en el mismo contenedor) y MongoDB 8.0, levantados con `docker compose up -d`. Una página de estado (`/estado`, y `/` redirige a ella) comprueba la conexión a MongoDB en cada petición y responde 200 o 503. Pint, Larastan y Pest quedan configurados y pasan dentro del contenedor. Las decisiones técnicas están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4.28

**Dependencias principales**: Laravel 13.45, `mongodb/laravel-mongodb` 5.12.2, extensión `mongodb` 2.5.10, `apcu` y `pcov`

**Almacenamiento**: MongoDB 8.0.38 (base de datos `pmbok`; `pmbok_test` para las pruebas)

**Pruebas**: Pest 5.4 con `pest-plugin-laravel` 5.0, cobertura con PCOV

**Plataforma**: contenedores Linux con Docker Compose (Docker Desktop en Windows y macOS)

**Tipo de proyecto**: aplicación web MVC con renderizado en el servidor (Blade)

**Objetivos de rendimiento**: página de estado en menos de 1 s con la base de datos disponible (medido: unos 0,16 s); en menos de 5 s con la base de datos caída (medido: unos 2 s con el proceso caído y unos 4 s con el contenedor detenido, por la resolución del nombre)

**Restricciones**: sin internet después de la primera descarga; sin secretos en el repositorio; los mismos comandos en Windows, macOS y Linux

**Escala/alcance**: 1 página, 2 servicios de Compose, 3 herramientas de calidad

## Comprobación de la constitución

*Puerta: antes de la fase 0 y otra vez después del diseño.*

| Principio | Cómo lo cumple esta spec | Estado |
|---|---|---|
| I. Marco PMBOK 7 | No toca el dominio. | No aplica |
| II. Aislamiento y mínimo privilegio | La página de estado es pública y no muestra datos de proyectos ni secretos (FR-007). La autorización llega con 002. | Cumple |
| III. Trazabilidad | Sin acciones que auditar. | No aplica |
| IV. Test-first | Las pruebas de la página de estado y del Service se escriben antes que el código (`tasks.md`). El Service `ComprobadorDeEstado` queda cubierto al 100 %. | Cumple |
| V. Calidad continua | Pint, Larastan y Pest configurados y en verde dentro del contenedor. El workflow de CI es de la spec 016. | Cumple |
| VI. Usabilidad y presentación | Página en español, con el estado en texto (no solo en color), sin CDN y usable con teclado. Estilo mínimo propio hasta que llegue la base visual (017). | Cumple |
| VII. MVC simple | Controller invocable delgado, Service con la lógica y vista Blade. Única dependencia nueva fuera de la constitución: la imagen base de PHP, justificada en [research.md](research.md) R1. | Cumple |
| VIII. Specs pequeñas | Una sola página demostrable; sin datos de demostración (013). | Cumple |
| Restricciones técnicas | Versiones de la sección 12.1 del plan, fijadas (research R10). | Cumple |

Revisión después del diseño: sin cambios; ninguna violación que justificar.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/001-base-aplicacion/
├── spec.md
├── plan.md              # este archivo
├── research.md          # decisiones técnicas (fase 0)
├── data-model.md        # fase 1
├── quickstart.md        # fase 1: cómo validar la spec
├── contracts/
│   ├── pagina-estado.md        # contrato HTTP de /estado y /
│   └── comandos-desarrollo.md  # comandos de arranque y de calidad
├── checklists/
│   └── requirements.md
└── tasks.md             # /speckit-tasks
```

### Código fuente (raíz del repositorio)

```text
app/
├── Http/Controllers/
│   ├── Controller.php
│   └── EstadoController.php        # invocable: GET /estado
├── Models/
│   └── User.php                    # hereda de MongoDB\Laravel\Auth\User (se completa en 002)
├── Providers/AppServiceProvider.php
└── Services/
    ├── ComprobadorDeEstado.php     # ping a MongoDB
    └── EstadoDelSistema.php        # objeto de valor con el resultado
config/database.php                 # conexión mongodb por defecto, tiempo de espera corto
resources/views/estado.blade.php    # página de estado en español, sin CDN
routes/web.php                      # / → /estado; GET /estado
tests/
├── Pest.php
├── TestCase.php
├── Feature/
│   ├── PaginaEstadoTest.php
│   └── ComprobadorDeEstadoTest.php
└── Unit/
    └── EstadoDelSistemaTest.php
docker/app/
├── Dockerfile                      # PHP 8.4 FPM + Nginx + mongodb, apcu y pcov
└── entrypoint.d/20-preparar-laravel.sh
docker-compose.yml                  # servicios app y mongodb (015 añade el resto)
phpstan.neon                        # Larastan nivel 6
pint.json                           # preset laravel
phpunit.xml                         # Pest; base de datos pmbok_test
.env.example                        # sin secretos
README.md                           # arranque, página de estado y herramientas de calidad
```

**Decisión de estructura**: un único proyecto Laravel en la raíz del repositorio, junto a `docs/`, `specs/` y `plan.md`. Es la estructura estándar de Laravel (ADR-001, MVC) y la que esperan las demás specs. Lo propio de Docker va en `docker/`, por servicio, para que la spec 015 añada ahí la configuración de Prometheus y Grafana.

## Seguimiento de la complejidad

Sin violaciones de la constitución que justificar.
