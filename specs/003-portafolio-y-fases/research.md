# Investigación: Portafolio de proyectos y motor de fases

## R1. Fases embebidas en el proyecto

- **Decisión**: `proyectos.fases[]` con exactamente 5 elementos, en orden. Cada uno tiene `fase`, `fecha_inicio`, `completada`, `entregables[]`, `propuesta` y `aprobaciones[]`. Las fechas embebidas se guardan como texto ISO 8601 en UTC.
- **Por qué**: ADR-002 embebe FaseProyecto, EntregableObligatorio y AprobacionFase, porque se leen siempre con el proyecto. Las fechas en texto evitan depender de cómo convierte el paquete las fechas anidadas, que no pasan por los *casts* de Eloquent.
- **Alternativas**: subdocumentos con `embedsMany` (más magia y difícil de tipar con Larastan) o una colección `fases` (contradice ADR-002).

## R2. Plantilla de entregables obligatorios en su propia colección

- **Decisión**: la colección `plantillas_fase` guarda un documento por fase con su lista de entregables (`clave`, `nombre`, `dominios`). Una migración la crea con un índice único por `fase` y la lista por defecto. Cada proyecto copia la lista de una fase cuando esa fase empieza.
- **Por qué**: CU-05 y RQ-13 piden que los obligatorios se puedan configurar. Copiar la lista al empezar la fase cumple FR-019, porque una fase en curso no cambia por sorpresa. La clave (el nombre en *slug*) permite que las specs 004 a 009 marquen sus entregables desde el código.
- **Alternativas**:
  - Copiar las 5 listas al registrar el proyecto: los cambios de configuración no llegarían a los proyectos en curso.
  - Una configuración en `config/`: el Superadmin no podría cambiarla.
- **Para documentación**: ADR-002 no lista esta colección. Al cerrar el nivel 1, conviene añadirla a la tabla de embebido y referencia.

## R3. Estado del proyecto

- **Decisión**: `estado` puede valer `en_curso`, `pendiente_aprobacion` o `archivado`. El atributo `archivado` del diagrama de clases se deriva de `estado`.
- **Por qué**: el portafolio filtra por estado (`R-003`), y «esperando aprobación» es lo que más interesa al Aprobador. Guardar el booleano además permitiría estados contradictorios.

## R4. Doble decisión sin transacciones

- **Decisión**: todos los cambios del motor de fases (marcar, proponer, aprobar y rechazar) actualizan con una condición: `where _id, fase_actual = X, estado = el leído y version = la leída`, y suben `version` en uno. Si no se actualiza ningún documento, otra persona ya cambió el proyecto. La versión evita aplicar una decisión sobre una propuesta distinta de la leída (rechazada y vuelta a proponer entretanto) y que una marca de entregable pise otra hecha desde otra pestaña (añadido tras la revisión de código).
- **Por qué**: MongoDB sin replica set no tiene transacciones (P-09). La operación sobre un solo documento sí es atómica, y FR-014 queda garantizado.

## R5. Errores de reglas de negocio

- **Decisión**: los servicios lanzan `ValidationException` con el mensaje en español y la clave del campo. El controlador no los captura: Laravel vuelve atrás con el error junto al formulario.
- **Por qué**: así se respeta FR-022 sin repetir código en cada controlador, y la regla vive en el servicio, que las specs de fase reutilizan.

## R6. Autorización

- **Decisión**: `ProyectoPolicy` se amplía con estas reglas:
  - `viewAny`: cualquier persona con sesión; el listado se filtra en el servicio.
  - `create` y `administrar`: el Superadmin; `administrar` exige además que el proyecto no esté archivado.
  - `update`: como en la 002, pero falso si el proyecto está archivado.
  - `aprobar`: sigue igual; el estado se comprueba en el servicio.
  - La configuración se autoriza con el Gate `configurar-fases` (Superadmin).
- **Por qué**: ADR-003 dice que el Superadmin registra (CU-07 y CU-08) pero no gestiona. Archivado significa solo lectura (FR-013).

## R7. Gerente y membresías

- **Decisión**: el gerente nunca es también miembro de su proyecto. Al asignar como gerente a alguien que ya es miembro, la validación pide quitar antes la membresía. Un Superadmin no puede ser miembro ni gerente.
- **Por qué**: evita los casos ambiguos de la matriz, como el del gerente que también es Aprobador (FR-019 de la 002).
