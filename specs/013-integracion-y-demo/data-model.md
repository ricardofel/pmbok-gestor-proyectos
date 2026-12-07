# Modelo de datos (fase 1): conjunto de datos de la demo

Esta spec no crea entidades nuevas. Usa las clases de `docs/arquitectura.json` (Usuario, Proyecto,
Membresía y los artefactos de cada fase) tal como las implementen 003 a 009. Este documento fija
**qué datos** siembra la demo.

## Usuarios (19)

| Rol | Cantidad | Correo | Proyectos |
|---|---|---|---|
| Superadmin | 1 | `superadmin@example.com` | todos, solo lectura |
| Gerente de proyecto | 3 | `gerente1@example.com` a `gerente3@example.com` | gerente 1: P1 y P2; gerente 2: P3 y P4; gerente 3: P5 |
| Aprobador (membresía) | 5 | `aprobador1@example.com` a `aprobador5@example.com` | uno en cada proyecto, en el mismo orden |
| Miembro (membresía) | 10 | `miembro1@example.com` a `miembro10@example.com` | dos en cada proyecto: 1 y 2 en P1, 3 y 4 en P2, y así sucesivamente |

Todos tienen la misma contraseña de demostración, que se documenta en el README.

## Proyectos (5)

| Id | Fase | Salud esperada | Lo que necesita su paso del guion |
|---|---|---|---|
| P1 | Inicio | verde | Acta en borrador. El paso 3 del guion usa un proyecto creado en vivo; P1 es su respaldo del plan B y el caso del 403 (el gerente 2 no puede abrirlo, escenario 6 de la Historia 1) |
| P2 | Planificación | verde | Acta aprobada; EDT, cronograma y riesgos con severidad; líneas base sin proponer (paso 4) |
| P3 | Ejecución | amarillo | Líneas base aprobadas; tareas en las columnas del Kanban; horas y costos registrados; un entregable presentado y pendiente de conformidad (paso 5) |
| P4 | Seguimiento y control | rojo | Valor ganado con desvío de costo y de plazo; ninguna solicitud de cambio abierta (paso 6) |
| P5 | Cierre | verde | Todos los entregables aceptados y todos los obligatorios del cierre listos, sin cerrar (paso 7) |

## Reglas de validación

- Exactamente 5 proyectos, uno por fase, y al menos uno en cada color (FR-002).
- Cada usuario con membresía la tiene en un solo proyecto (FR-001).
- Cada proyecto posterior a Inicio tiene en su historial las aprobaciones de cada paso de fase y su auditoría (FR-004).
- Repetir la siembra no duplica nada: el reinicio parte de una base vacía (FR-005).

`tests/Feature/Demo/DatosDemoTest.php` comprueba estas reglas.
