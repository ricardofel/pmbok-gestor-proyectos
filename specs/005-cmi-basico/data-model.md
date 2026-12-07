# Data Model: CMI básico (spec 005)

Esta spec **no crea colecciones ni campos**. Lee `proyectos` y `usuarios` tal como los dejó la spec 003 y calcula los indicadores al vuelo (research R1).

## Lo que se lee

| Colección | Campos | Para qué |
|---|---|---|
| `proyectos` | `nombre`, `gerente_id`, `fase_actual`, `estado` | Identificación, distribución por fase, por gerente y por estado |
| `proyectos` | `fases[fase_actual].fecha_inicio` | Días en la fase |
| `proyectos` | `fases[fase_actual].entregables[].{nombre, completado}` | Entregables completos y pendientes |
| `proyectos` | `fases[fase_actual].propuesta.fecha` | Días esperando aprobación |
| `usuarios` | `nombre` | Nombre del gerente |

## Valores calculados (no se guardan)

### `Semaforo` (enum)

`verde`, `amarillo`, `rojo`, con una gravedad 0, 1 y 2 para elegir el peor.

### Indicador

| Campo | Tipo | Notas |
|---|---|---|
| `clave` | string | `dias_en_fase` o `dias_esperando_aprobacion` |
| `nombre` | string | «Días en la fase», «Días esperando aprobación» |
| `valor` | int | Días completos (research R4) |
| `amarillo`, `rojo` | int | Umbrales de `config/indicadores.php` (research R2) |
| `semaforo` | `Semaforo` | `rojo` si valor ≥ rojo; `amarillo` si valor ≥ amarillo; si no, `verde` |

### CMI de proyecto

`proyecto`, `gerente` (nombre o null), `fase`, `estado`, `dias_en_fase`, `dias_esperando` (null si no espera), `completos` y `pendientes` (listas de nombres), `porcentaje` (0–100, entero; 0 si no hay entregables), `indicadores` (lista de Indicador) y `salud` (`Semaforo` o null si está archivado, research R3).

### CMI de portafolio

- `totales`: `proyectos`, `en_curso`, `pendiente_aprobacion`, `archivados`.
- `por_fase`: las 5 fases en orden con el número de proyectos no archivados en cada una.
- `por_gerente`: nombre, proyectos y proyectos en alerta, ordenado por nombre.
- `por_salud`: verde, amarillo y rojo con su número de proyectos.
- `alertas`: CMI de los proyectos con salud amarilla o roja, los rojos primero y, dentro de cada color, los de más días en la fase primero; cada una con su motivo (el indicador peor).

## Umbrales por defecto (`config/indicadores.php`)

| Indicador | Amarillo desde | Rojo desde |
|---|---|---|
| Días en la fase | 30 | 60 |
| Días esperando aprobación | 3 | 7 |
