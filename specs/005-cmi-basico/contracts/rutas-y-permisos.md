# Contrato: rutas y permisos del CMI básico (spec 005)

## Rutas

| Método y URI | Nombre | Autorización | Respuesta |
|---|---|---|---|
| `GET /proyectos/{proyecto}/cmi` | `proyectos.cmi` | `can:verCmi,proyecto` | Vista `cmi.proyecto` |
| `GET /cmi` | `cmi.portafolio` | `can:ver-cmi-portafolio` | Vista `cmi.portafolio` |

Las dos van dentro del grupo `auth` existente. Sin escritura: no hay formularios ni registro en la bitácora.

## Matriz

| Persona | `verCmi` (CMI de proyecto) | `ver-cmi-portafolio` |
|---|---|---|
| Superadmin | ✅ (lectura, DE-08), también archivados | ✅ |
| Gerente asignado | ✅, también archivados | ❌ 403 |
| Aprobador del proyecto | ❌ 403 | ❌ 403 |
| Miembro del proyecto | ❌ 403 | ❌ 403 |
| Gerente de otro proyecto | ❌ 403 | ❌ 403 |

## Servicio `App\Services\Indicadores`

- `deProyecto(Proyecto $proyecto): array` — CMI de proyecto (data-model.md).
- `dePortafolio(): array` — CMI de portafolio (data-model.md).
- `semaforo(int $valor, int $amarillo, int $rojo): Semaforo`.

Para la spec 010: los umbrales se leen de `config('indicadores')`; cambiar la fuente (CU-06) no cambia la interfaz del servicio. Para la spec 008: los indicadores de valor ganado se añaden a la lista `indicadores` del CMI de proyecto y entran en la salud con la misma regla del peor semáforo.
