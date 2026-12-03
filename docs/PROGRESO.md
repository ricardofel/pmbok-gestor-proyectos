# PROGRESO - Diagramas de arquitectura

Generado automáticamente el 2026-12-03. Se actualiza tras cada diagrama.
Estado: `[x]` = 0 avisos y PNG revisado, `[~]` = 0 avisos sin PNG revisado, `[ ]` = pendiente, `[!]` = problema.

---

## Vista +1 Escenarios - Casos de uso

- [x] `05-escenarios/casos-uso-acceso-y-administracion.drawio` - 0 avisos, PNG revisado (librería nueva) - CU-01..06
- [x] `05-escenarios/casos-uso-portafolio-y-fases.drawio` - CU-07..12 (piloto aprobado)
- [x] `05-escenarios/casos-uso-inicio.drawio` - CU-13..15 - 0 avisos, PNG revisado (librería nueva)
- [x] `05-escenarios/casos-uso-planificacion.drawio` - CU-16..18, CU-41 - 0 avisos, PNG revisado (librería nueva)
- [x] `05-escenarios/casos-uso-ejecucion.drawio` - CU-19..23, CU-40 - 0 avisos, PNG revisado (librería nueva)
- [x] `05-escenarios/casos-uso-seguimiento-control-y-cierre.drawio` - CU-24..29 - 0 avisos, PNG revisado (librería nueva)
- [x] `05-escenarios/casos-uso-cuadros-de-mando.drawio` - CU-30..32 - 0 avisos, PNG revisado (librería nueva)
- [x] `05-escenarios/casos-uso-calidad-y-operacion.drawio` - 0 avisos, PNG revisado (librería nueva) - CU-33..38

## Vista +1 Escenarios - Secuencias BCE

- [ ] `05-escenarios/secuencia-cu-01-iniciar-sesion.drawio` (ESC-01 / CU-01)
- [ ] `05-escenarios/secuencia-cu-30-consultar-cmi-de-proyecto.drawio` (ESC-02 / CU-30)
- [ ] `05-escenarios/secuencia-cu-10-proponer-avance-de-fase.drawio` (ESC-03 / CU-10)
- [ ] `05-escenarios/secuencia-cu-13-elaborar-acta-de-constitucion.drawio` (ESC-04 / CU-13)
- [ ] `05-escenarios/secuencia-cu-24-calcular-valor-ganado.drawio` (ESC-05 / CU-24)
- [x] `05-escenarios/secuencia-cu-26-aprobar-solicitud-de-cambio.drawio` (ESC-06 / CU-26, piloto)
- [ ] `05-escenarios/secuencia-cu-28-cerrar-proyecto.drawio` (ESC-07 / CU-28)
- [x] `05-escenarios/secuencia-cu-33-verificar-pull-request.drawio` (ESC-08 / CU-33, piloto)

## Vista lógica - Clases

- [x] `01-vista-logica/clases-acceso-portafolio-y-fases.drawio` - 0 avisos, PNG revisado (tanda 1)
- [x] `01-vista-logica/clases-inicio-y-planificacion.drawio` - 0 avisos, PNG revisado (tanda 1)
- [x] `01-vista-logica/clases-ejecucion-control-y-cierre.drawio` - 0 avisos, PNG revisado (tanda 1)
- [x] `01-vista-logica/clases-cuadros-de-mando.drawio` - 0 avisos, PNG revisado (tanda 1)

## Vista lógica - Estados

- [ ] `01-vista-logica/estados-ciclo-de-vida-de-proyecto.drawio`
- [ ] `01-vista-logica/estados-ciclo-de-vida-de-entregable.drawio`
- [ ] `01-vista-logica/estados-ciclo-de-vida-de-solicitudcambio.drawio`

## Vista de procesos - Actividades

- [x] `02-vista-procesos/actividades-avance-de-fase.drawio` - 0 avisos, PNG revisado (librería nueva)
- [x] `02-vista-procesos/actividades-conformidad-de-entregables.drawio` - 0 avisos, PNG revisado (librería nueva)
- [x] `02-vista-procesos/actividades-control-de-cambios.drawio` - 0 avisos, PNG revisado (librería nueva)
- [x] `02-vista-procesos/actividades-ciclo-sdd-de-una-spec.drawio` - 0 avisos, PNG revisado (librería nueva)
- [x] `02-vista-procesos/actividades-pipeline-de-pull-request.drawio` - 0 avisos, PNG revisado (librería nueva)
- [x] `02-vista-procesos/actividades-despliegue-a-produccion.drawio` - 0 avisos, PNG revisado (librería nueva)

## Vista de desarrollo - Componentes

- [ ] `03-vista-desarrollo/componentes-nucleo-de-la-aplicacion.drawio`
- [x] `03-vista-desarrollo/componentes-presentacion-exportacion-y-metricas.drawio` - 0 avisos, PNG revisado (librería nueva)
- [ ] `03-vista-desarrollo/componentes-cadena-de-calidad-y-alertas.drawio`

## Vista física - Despliegue

- [ ] `04-vista-fisica/despliegue-entorno-local-con-docker-compose.drawio`
- [ ] `04-vista-fisica/despliegue-entorno-efimero-de-ci.drawio`
- [ ] `04-vista-fisica/despliegue-entorno-objetivo-de-produccion.drawio`

---

## Decisiones tomadas sin consultar

- **2026-12-03**: Los generadores eran plantillas con datos falsos. Los drawio files existentes contenían datos de ejemplo
  ("Pedidos", "Cliente", etc.) en lugar del contenido real. Decisión: reimplementar todos los generadores con datos
  reales de arquitectura.json. Las secuencias ya estaban correctas (generadas automáticamente desde el JSON).
- **2026-12-03**: El paquete "Portafolio y fases" tenía su drawio correcto (es el piloto de tanda 1). Los otros 7
  paquetes de casos de uso necesitan implementación.
- **2026-12-03**: draw.io Desktop ya está instalado: construir.py exporta los PNG.
- **2026-12-03 (tanda 1)**: los 4 generadores de clases leen las clases del plan y las relaciones de arquitectura.json
  (antes había relaciones inventadas, p. ej. Tarea -> SolicitudCambio, y faltaba Proyecto). Las clases de otro
  paquete se dibujan rellenas con el color de su paquete y con «(de <paquete>)» bajo el nombre. Colores por
  paquete: Acceso azul, Inicio morado, Ejecución amarillo, Cuadros de mando rojo; enumeraciones verdes.

## Resumen final

(Se actualiza al terminar todo)
