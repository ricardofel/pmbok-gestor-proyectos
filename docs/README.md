# Documentación de arquitectura - Gestor de proyectos de software PMBOK

Modelo de vistas **4+1** (Kruchten) con diagramas UML en draw.io.

| Carpeta o archivo | Contenido |
|---|---|
| `arquitectura.json` | La especificación: actores, casos de uso, clases, estados, procesos, componentes, despliegue, escenarios y plan de diagramas. Es la fuente única de contenido |
| `01-vista-logica/` | Vista lógica: qué conceptos y responsabilidades tiene el sistema (clases, estados). |
| `02-vista-procesos/` | Vista de procesos: cómo se comporta en ejecución (actividades, flujos, concurrencia). |
| `03-vista-desarrollo/` | Vista de desarrollo: cómo se organiza el código y los módulos (componentes, paquetes). |
| `04-vista-fisica/` | Vista física: sobre qué infraestructura corre (despliegue). |
| `05-escenarios/` | Escenarios (+1): los casos de uso y las secuencias que los realizan. |
| `img/` | Imágenes (PNG con el XML incrustado) de todos los diagramas, una subcarpeta por vista |
| `herramientas/` | Librería y generadores en Python que producen los `.drawio` |

## Cómo se trabaja

1. Se completa `arquitectura.json` y se comprueba con `python herramientas/libreria/arquitectura.py validar arquitectura.json`.
2. `python herramientas/construir.py` valida la especificación, dibuja las secuencias BCE de los escenarios, ejecuta los
   generadores de `herramientas/generadores/`, valida los `.drawio`, comprueba su fidelidad con `arquitectura.json`
   (`herramientas/libreria/fidelidad.py`: FALLO si falta o sobra algo, AVISO si un texto no coincide) y exporta las imágenes.
3. Los `.drawio` se **generan**: el script y la especificación son la fuente de verdad. Regenerar sobrescribe los
   cambios hechos a mano en draw.io; si editas un diagrama a mano, deja de regenerarlo.
4. `INDICE.md` se actualiza solo con cada `construir.py`.

## Convenciones

- Los nombres de actores, clases y componentes salen de `arquitectura.json` y son idénticos en todos los diagramas.
- Secuencia con notación BCE (actor, boundary, control, entity).
- Un color suave por paquete o servicio, igual en todos los diagramas.
