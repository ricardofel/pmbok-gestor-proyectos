# Especificación: Fase de Cierre (spec 009)

**Rama**: `feat/009-fase-cierre`

**Creada**: 2026-12-07

**Estado**: En progreso

**Nivel**: 1 · **Tamaño**: S · **Responsable**: Daniel Campoverde · **Issue**: #13

**Depende de**: 020 (modelo de datos de las fases); el informe final usa los cortes de valor ganado (020 / 007)

**Entrada**: ficha 009 (`plan.md` secciones 3.7 y 7.2): aceptación formal de los entregables; informe final frente a la línea base (alcance, plazo, costo y calidad); lecciones aprendidas; archivo en solo lectura.

**Cubre**: CU-28, CU-29; `R-009`; escenario ESC-07; dominios Entrega y Medición.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Verificación de conformidad y lecciones aprendidas (Prioridad: P1)

El gerente asignado verifica en Cierre que todos los entregables del proyecto cuentan con aceptación formal del cliente y que no existen solicitudes de cambio pendientes de resolver, registrando la conformidad del cliente. Además, registra y consulta lecciones aprendidas (y puede consultar las lecciones de otros proyectos).

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre con algún entregable sin aceptar (pendiente, presentado o rechazado) o con alguna solicitud de cambio en estado `Propuesta`, **cuando** intenta confirmar la conformidad o proponer el cierre, **entonces** el sistema lo impide con un mensaje claro.
2. **Dado** todos los entregables aceptados (o ninguno registrado en contra) y cero solicitudes de cambio pendientes, **cuando** el gerente confirma la conformidad, **entonces** se marca el entregable obligatorio `conformidad-del-cliente` y queda auditado.
3. **Dado** un proyecto en Cierre en curso, **cuando** el gerente registra o quita una lección aprendida, **entonces** se guarda en `lecciones` con usuario, fase y fecha, se audita y `lecciones-aprendidas` refleja si hay al menos una lección.

---

### Historia 2 - Informe final frente a las líneas base y archivo en solo lectura (Prioridad: P1)

El gerente elabora el informe final comparando alcance, plazo, costo (apoyado en las líneas base vigentes y el último corte de valor ganado, si existe) y calidad. Al completarse los entregables obligatorios y aprobarse el cierre por el Aprobador, el proyecto queda archivado en solo lectura y visible en el portafolio.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre en curso, **cuando** el gerente guarda el informe final con las comparaciones de alcance, plazo, costo y calidad, **entonces** se guarda en `proyectos.informe_final`, se audita y se marca `informe-final`.
2. **Dado** un proyecto en Cierre con entregables obligatorios completos, sin entregables de cliente pendientes ni cambios pendientes y con Aprobador activo, **cuando** el gerente propone el cierre y el Aprobador lo aprueba, **entonces** el proyecto pasa a estado `Archivado`, conserva el informe final y las lecciones, y sigue visible en el portafolio.
3. **Dado** un proyecto ya archivado, **cuando** alguien intenta editar el informe, registrar lecciones, confirmar conformidad o proponer/aprobar cambios en Cierre, **entonces** recibe 403.

## Requisitos funcionales

- **FR-001**: Todas las rutas exigen sesión y usuario activo (`auth`, `activo`) y autorización mediante `ProyectoPolicy` (`view`, `update`, `aprobar`).
- **FR-002**: No se puede confirmar conformidad, proponer cierre ni aprobar cierre mientras exista algún entregable con estado distinto de `Aceptado` o alguna solicitud de cambio en estado `Propuesta`.
- **FR-003**: El resumen de cierre consulta la línea base vigente de alcance, cronograma y costo (`LineaBase::vigenteDe`) y el último `CorteValorGanado` del proyecto (cuando existe) para mostrar BAC, PV, EV, AC, CPI, SPI, EAC y VAC.
- **FR-004**: Un proyecto archivado solo permite lectura (`show` y consulta en portafolio) y rechaza cualquier modificación con 403.
- **FR-005**: Todas las vistas usan `<x-layout>` y los componentes de la spec 017 sin CDN ni colores fuera del tema.
