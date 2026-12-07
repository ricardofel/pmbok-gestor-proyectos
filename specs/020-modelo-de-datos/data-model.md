# Modelo de datos de las fases (spec 020)

Contrato para las specs 004, 007, 009 y 010. Sigue las clases de `docs/arquitectura.json` y el reparto de ADR-002 (qué se embebe y qué va en colección propia). Las decisiones están en [research.md](research.md).

Convenciones:
- Campos en `snake_case`.
- Identificadores como texto (el `_id` de MongoDB, que Eloquent expone como `id`).
- **Importes:** número con 2 decimales.
- **Fechas:**
  - En las colecciones propias: fecha de MongoDB (cast `date` o `datetime`). Las de solo día (cast `date`) se asignan como texto `AAAA-MM-DD` o como `CarbonImmutable::today()`, y se leen en la zona de la aplicación (research R2).
  - Dentro de un documento embebido: texto `AAAA-MM-DD`, o ISO 8601 en UTC si lleva hora, como en la 003.

## Enumerados (`app/Enums`)

Todos tienen `etiqueta()` en español, como los de la 003. Resuelven el pendiente P-14.

| Enumerado | Valores (`valor` → etiqueta) | Uso |
|---|---|---|
| `TipoLineaBase` | `alcance` → Alcance, `cronograma` → Cronograma, `costo` → Costo | `LineaBase.tipo`, `SolicitudCambio.tipo_linea_base` |
| `EnfoqueDesarrollo` | `predictivo` → Predictivo, `agil` → Ágil, `hibrido` → Híbrido | `proyectos.plan.enfoque` |
| `Nivel` | `bajo` → Bajo, `alto` → Alto | Poder e interés de un interesado (matriz de 2 × 2) |
| `ResponsabilidadRaci` | `R` → Responsable, `A` → Aprobador, `C` → Consultado, `I` → Informado | `proyectos.plan.raci[].responsabilidad` |
| `EstadoTarea` | `por_hacer` → Por hacer, `en_curso` → En curso, `hecha` → Hecha | Columnas del Kanban |
| `PrioridadIncidente` | `baja` → Baja, `media` → Media, `alta` → Alta | `Incidente.prioridad` |
| `EstadoIncidente` | `abierto` → Abierto, `resuelto` → Resuelto | `Incidente.estado` |
| `EstadoEntregable` | `pendiente` → Pendiente, `presentado` → Presentado, `aceptado` → Aceptado, `rechazado` → Rechazado | `Entregable.estado` |
| `EstadoSolicitudCambio` | `propuesta` → Propuesta, `aprobada` → Aprobada, `rechazada` → Rechazada | `SolicitudCambio.estado` |
| `EstadoRiesgo` | `abierto` → Abierto, `cerrado` → Cerrado | `Riesgo.estado` |
| `Severidad` | `baja` → Baja (1 a 4), `media` → Media (5 a 12), `alta` → Alta (15 a 25) | `Riesgo::nivel()`; `Severidad::desde(int)` |

## Embebido en `proyectos` (modelo `Proyecto`)

Son campos nuevos del documento del proyecto. Valen `null` (o lista vacía) mientras la spec de su fase no los rellena. Los tipos de PHPStan están en `App\Models\Proyecto`.

### `acta`: ActaConstitucion (0..1)

| Campo | Tipo | Notas |
|---|---|---|
| `objetivo`, `justificacion`, `alcance_alto_nivel`, `supuestos`, `restricciones` | texto | |
| `presupuesto_preliminar` | importe | |
| `fecha_inicio`, `fecha_fin` | `AAAA-MM-DD` | Fechas preliminares |
| `aprobada` | booleano | |
| `aprobacion` | `{fecha, usuario_id, comentario}` o `null` | La rellena `aprobar(aprobador, comentario)`. `fecha` en ISO 8601 UTC |

El sponsor es el interesado con rol «Sponsor», y quien aprueba el acta es un Aprobador del proyecto (CU-14, research R4).

### `interesados[]`: Interesado (0..*)

| Campo | Tipo |
|---|---|
| `id` | texto (UUID), para editar o quitar un interesado concreto |
| `nombre`, `rol`, `estrategia` | texto |
| `poder`, `interes` | `Nivel` |

### `plan`: PlanProyecto (0..1)

| Campo | Tipo |
|---|---|
| `enfoque` | `EnfoqueDesarrollo` |
| `plan_comunicaciones` | texto |
| `criterios_calidad` | lista de texto |
| `raci[]` | `{actividad, persona, responsabilidad: ResponsabilidadRaci}` (AsignacionRaci) |

### `informe_final`: InformeFinal (0..1)

| Campo | Tipo |
|---|---|
| `comparacion_alcance`, `comparacion_plazo`, `comparacion_costo`, `comparacion_calidad` | texto |
| `fecha` | ISO 8601 UTC |

## Colecciones propias

Todas llevan `proyecto_id` y fechas de creación y modificación (`created_at`, `updated_at`). `Proyecto` tiene una relación por colección, que devuelve solo las suyas.

### `lineas_base`: LineaBase (`Proyecto::lineasBase()`)

| Campo | Tipo | Notas |
|---|---|---|
| `tipo` | `TipoLineaBase` | |
| `version` | entero ≥ 1 | |
| `vigente` | booleano | Una sola vigente por proyecto y tipo; la garantiza el servicio de la spec que la cambia |
| `fecha_aprobacion` | fecha y hora o `null` | `null` = propuesta aún sin aprobar |
| `solicitud_cambio_id` | texto o `null` | La solicitud que generó esta versión (la 1 no tiene) |
| `snapshot` | objeto | Copia inmutable de la versión, según el tipo (abajo) |

**Contenido del `snapshot` según el tipo** (ElementoAlcance, Actividad y PartidaPresupuesto):

| Tipo | `snapshot` |
|---|---|
| `alcance` | `{elementos: [{nombre, tipo, prioridad: entero}]}` |
| `cronograma` | `{actividades: [{nombre, inicio: AAAA-MM-DD, fin: AAAA-MM-DD, es_hito: booleano}]}` |
| `costo` | `{partidas: [{concepto, monto: importe}]}` |

**Métodos:**
- `LineaBase::vigenteDe(string $proyectoId, TipoLineaBase $tipo): ?LineaBase`;
- `montoTotal(): float`, la suma de `snapshot.partidas[].monto`, que es el BAC. Vale 0 si la línea base no es de costo.

**Índice:** `{proyecto_id, tipo, version}` único.

### `tareas`: Tarea (`Proyecto::tareas()`)

| Campo | Tipo |
|---|---|
| `titulo` | texto |
| `estado` | `EstadoTarea` |
| `avance` | entero de 0 a 100 (porcentaje) |
| `responsable_id` | texto (usuario) o `null` |
| `fecha_inicio`, `fecha_fin` | fecha o `null` |

**Relaciones:** `proyecto()`, `responsable()` y `registrosHoras()`.

**Índices:** `{proyecto_id, estado}` y `responsable_id`.

### `registros_horas`: RegistroHoras (`Proyecto::registrosHoras()`)

| Campo | Tipo |
|---|---|
| `tarea_id` | texto |
| `usuario_id` | texto (quién registra) |
| `fecha` | fecha |
| `horas` | número > 0 con 2 decimales |
| `costo` | importe |

**Relaciones:** `tarea()` y `usuario()`.

**Índices:** `{proyecto_id, fecha}` y `tarea_id`.

El costo real (AC) a una fecha es la suma de `costo` hasta esa fecha.

### `incidentes`: Incidente (`Proyecto::incidentes()`)

| Campo | Tipo |
|---|---|
| `descripcion` | texto |
| `prioridad` | `PrioridadIncidente` |
| `responsable` | texto o `null` |
| `estado` | `EstadoIncidente` |
| `resolucion` | texto o `null` |
| `fecha_resolucion` | fecha y hora o `null` |

**Índice:** `{proyecto_id, estado}`.

### `entregables`: Entregable (`Proyecto::entregables()`)

| Campo | Tipo |
|---|---|
| `nombre` | texto |
| `estado` | `EstadoEntregable` |
| `evidencias[]` | EvidenciaConformidad: `{fecha: ISO 8601 UTC, usuario_id, aceptado: booleano, comentario, motivo: texto o null, adjunto: texto o null}` |

**Índice:** `{proyecto_id, estado}`.

El campo `adjunto` guarda solo una referencia (research R6).

### `solicitudes_cambio`: SolicitudCambio (`Proyecto::solicitudesCambio()`)

| Campo | Tipo | Notas |
|---|---|---|
| `solicitante_id` | texto | |
| `descripcion`, `justificacion`, `analisis_impacto` | texto | |
| `tipo_linea_base` | `TipoLineaBase` | La línea base que cambia |
| `snapshot_propuesto` | objeto | El `snapshot` completo que tendría la versión nueva, con el formato de su tipo |
| `estado` | `EstadoSolicitudCambio` | |
| `fecha` | fecha y hora | Cuando se propuso |
| `resuelta_por` | texto o `null` | |
| `fecha_resolucion` | fecha y hora o `null` | |
| `motivo_rechazo` | texto o `null` | |
| `linea_base_id` | texto o `null` | La versión que generó al aprobarse |

**Índice:** `{proyecto_id, estado}`.

### `riesgos`: Riesgo (`Proyecto::riesgos()`)

| Campo | Tipo |
|---|---|
| `descripcion`, `respuesta`, `responsable` | texto |
| `disparadores` | texto o `null` |
| `probabilidad`, `impacto` | entero de 1 a 5 |
| `estado` | `EstadoRiesgo` |

**Métodos:**
- `severidad(): int`, probabilidad × impacto, de 1 a 25;
- `nivel(): Severidad`;
- `esAlto(): bool`.

**Índice:** `{proyecto_id, estado}`.

### `lecciones`: LeccionAprendida (`Proyecto::lecciones()`)

| Campo | Tipo |
|---|---|
| `usuario_id` | texto (quién la registra) |
| `fase` | `Fase` (en qué fase se registró) |
| `descripcion` | texto |
| `fecha` | fecha |

**Índice:** `proyecto_id`.

### `cortes_evm`: CorteValorGanado (`Proyecto::cortesValorGanado()`)

| Campo | Tipo | Notas |
|---|---|---|
| `fecha_corte` | fecha | |
| `bac` | importe | BAC de la línea base de costo vigente en la fecha del corte (research R5) |
| `pv`, `ev`, `ac` | importe | |

Los cuatro importes son obligatorios. **Métodos**: `cv()` y `sv()` devuelven `float`; los demás devuelven `?float` y dan `null` si dividirían por cero, si el divisor falta o si dependen de un valor nulo:
- `cv()` = EV − AC;
- `sv()` = EV − PV;
- `cpi()` = EV ÷ AC;
- `spi()` = EV ÷ PV;
- `eac()` = BAC ÷ CPI;
- `etc()` = EAC − AC;
- `vac()` = BAC − EAC.

**Índice:** `{proyecto_id, fecha_corte}`.

## Fábricas (`database/factories`)

Una por modelo nuevo. Por defecto cada una crea su propio proyecto. Con `->for($proyecto)` se usa uno dado.

| Fábrica | Estados |
|---|---|
| `LineaBaseFactory` | `alcance()`, `cronograma()`, `costo(array $montos)`, `aprobada()`, `version(int, bool $vigente)`. Numera la versión sola si se crean de una en una; con `->count()`, fijarla con `version()` o `sequence()` |
| `TareaFactory` | `estado(EstadoTarea, int $avance)` |
| `RiesgoFactory` | `conSeveridad(int $probabilidad, int $impacto)`, `cerrado()` |
| `IncidenteFactory` | `resuelto()` |
| `EntregableFactory` | `estado(EstadoEntregable)` |
| `SolicitudCambioFactory` | `aprobada()`, `rechazada()` |
| `RegistroHorasFactory`, `LeccionAprendidaFactory`, `CorteValorGanadoFactory` | ninguno |
| `ProyectoFactory` | ya existía; añade `conActa(bool $aprobada)`, `conInteresados(int)` y `conPlan()` |
