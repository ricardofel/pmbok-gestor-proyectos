# Plan de implementación: Integración final, datos de demostración y documentación de entrega

**Rama**: `feat/013-integracion-y-demo` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/013-integracion-y-demo/spec.md`

> **Bloqueada para implementar** hasta que 009, 011, 016 y 018 estén fusionadas. Este plan fija el
> diseño. Los nombres exactos de modelos, colecciones y rutas se toman de lo que dejen 003 a 009, que
> siguen las clases de `docs/arquitectura.json`, y se confirman en `/speckit-tasks`.

## Resumen

Un seeder de demostración, idempotente y sin dependencias de red, crea 19 usuarios y 5 proyectos:
uno por fase y con los tres estados de salud representados. Cada proyecto lleva los artefactos que
pide su paso del guion. Un comando Artisan reinicia la base y vuelve a sembrar. Un test Pest de
integración recorre el ciclo de vida completo con los roles reales, y otro comprueba la forma de los
datos de la demo. El README final, `GUIA-DE-USO.md` y el ensayo del guion cierran la entrega.

## Contexto técnico

**Lenguaje y versión**: PHP 8.4 (Laravel 13)

**Dependencias principales**: `mongodb/laravel-mongodb` 5.12 o superior, la extensión `mongodb` 2.x
y Faker (incluido en Laravel) solo con semilla fija. Ninguna dependencia nueva.

**Almacenamiento**: MongoDB 8.0 (la base de la app en Docker Compose)

**Pruebas**: Pest 5 con PCOV; el test del recorrido corre en el job de tests del CI (spec 016)

**Plataforma**: contenedores Docker (local, CI efímero); la demo se hace en local sin internet

**Tipo de proyecto**: aplicación web MVC (Laravel + Blade)

**Objetivos de rendimiento**: reinicio completo en menos de 30 s en local (SC-003); test del recorrido en menos de 60 s

**Restricciones**: sin internet ni servicios externos reales; el correo va a Mailpit (DE-15); sin cambios en `docs/`

**Escala**: 19 usuarios y 5 proyectos, con los artefactos mínimos de cada fase

## Comprobación de la constitución

*Puerta: se revisa antes de la fase 0 y otra vez después de la fase 1.*

| Principio | Cómo lo cumple | Estado |
|---|---|---|
| I. PMBOK 7 | Un proyecto por fase, en el orden del ciclo; los proyectos avanzados traen las aprobaciones y los entregables obligatorios de las fases anteriores (FR-004) | Cumple |
| II. Aislamiento | Cada gerente, Aprobador y Miembro solo tiene sus proyectos. El test del recorrido incluye un 403 para un gerente no asignado | Cumple |
| III. Trazabilidad | El seeder crea los proyectos con los Services de 004 a 009, no con inserciones directas, así que la auditoría y las versiones de línea base salen solas | Cumple |
| IV. Test-first | Los tests de forma de los datos y del recorrido se escriben primero y fallan sin el seeder | Cumple |
| V. Calidad continua | Los dos tests corren en el CI del PR; sin checks en rojo | Cumple |
| VI. Usabilidad | No crea vistas. La guía por rol es texto | No aplica |
| VII. MVC simple | Seeder y comando Artisan, sin capas nuevas; reutiliza los Services existentes | Cumple |
| VIII. Incremental | Las historias P1 se entregan antes que la documentación (P2); si falta tiempo, cae la guía, no los datos | Cumple |

Sin violaciones: la tabla de complejidad no aplica.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/013-integracion-y-demo/
├── spec.md
├── plan.md              # este archivo
├── research.md          # fase 0
├── data-model.md        # fase 1: el conjunto de datos de la demo
├── quickstart.md        # fase 1: cómo validar la spec de punta a punta
├── contracts/
│   └── comando-demo-reiniciar.md
├── checklists/
│   └── requirements.md
└── tasks.md             # lo crea /speckit-tasks (no este comando)
```

### Código (raíz del repositorio)

```text
app/Console/Commands/
└── ReiniciarDemo.php            # php artisan demo:reiniciar
database/seeders/
├── DatabaseSeeder.php           # llama a DemoSeeder
├── DemoSeeder.php               # orquesta usuarios y proyectos
└── Demo/
    ├── UsuariosDemo.php         # 1 Superadmin, 3 gerentes, 5 Aprobadores y 10 Miembros
    └── ProyectosDemo.php        # un proyecto por fase, llevado con los Services
tests/Feature/
├── Demo/DatosDemoTest.php       # forma de los datos (FR-001 a FR-004)
├── Demo/ReiniciarDemoTest.php   # reinicio idempotente (FR-005)
└── Recorrido/CicloDeVidaCompletoTest.php   # Inicio a Cierre (FR-007, FR-008)
README.md                        # instalación, variables, demo, usuarios, enlace a docs/
GUIA-DE-USO.md                   # una sección por rol
```

**Decisión de estructura**: es una sola aplicación Laravel. Esta spec solo añade seeders, un
comando, tests y dos archivos Markdown en la raíz. No toca vistas, controladores ni `docs/`.

## Fases

- **Fase 0 (investigación)**: [research.md](research.md). Cubre cómo vaciar la base con MongoDB, cómo llevar los proyectos a su fase, la semilla fija, la contraseña de demo y dónde corre el test.
- **Fase 1 (diseño)**: [data-model.md](data-model.md), [contracts/comando-demo-reiniciar.md](contracts/comando-demo-reiniciar.md) y [quickstart.md](quickstart.md).
- **Revisión tras el diseño**: la comprobación de la constitución sigue sin violaciones.
