# Contrato: rutas y permisos de la spec 003

Todas las rutas exigen sesión y usuario activo (grupo `['auth', 'activo']` de la spec 002).

| Método y ruta | Nombre | Permiso | Qué hace |
|---|---|---|---|
| GET `/proyectos` | `proyectos.index` | `viewAny` de `Proyecto` (cualquiera con sesión) | Portafolio con los proyectos visibles y los filtros `fase`, `gerente` y `estado` |
| GET `/proyectos/crear` | `proyectos.create` | `create` de `Proyecto` (Superadmin) | Formulario de alta |
| POST `/proyectos` | `proyectos.store` | `create` | Registra el proyecto (CU-07 y CU-08) |
| GET `/proyectos/{proyecto}` | `proyectos.show` | `view` | Ficha: fases, lo que falta, decisiones y equipo |
| GET `/proyectos/{proyecto}/editar` | `proyectos.edit` | `administrar` (Superadmin, si no está archivado) | Formulario de nombre y gerente |
| PUT `/proyectos/{proyecto}` | `proyectos.update` | `administrar` | Guarda nombre y gerente |
| POST `/proyectos/{proyecto}/entregables/{clave}` | `proyectos.entregables.marcar` | `update` (gerente, si no está archivado) | `completado=1` o `0` en la fase actual |
| POST `/proyectos/{proyecto}/avance` | `proyectos.avance.proponer` | `update` | Propone el avance (CU-10 y CU-11) |
| POST `/proyectos/{proyecto}/avance/aprobar` | `proyectos.avance.aprobar` | `aprobar` (Aprobador que no es el gerente) | Aprueba con un comentario (CU-12) |
| POST `/proyectos/{proyecto}/avance/rechazar` | `proyectos.avance.rechazar` | `aprobar` | Rechaza con un comentario |
| POST `/proyectos/{proyecto}/miembros` | `proyectos.miembros.store` | `update` | Añade una membresía (CU-39) |
| PUT `/proyectos/{proyecto}/miembros/{membresia}` | `proyectos.miembros.update` | `update` | Cambia el papel |
| DELETE `/proyectos/{proyecto}/miembros/{membresia}` | `proyectos.miembros.destroy` | `update` | Quita la membresía |
| GET `/configuracion/fases` | `configuracion.fases` | Gate `configurar-fases` (Superadmin) | Entregables obligatorios de las 5 fases (CU-05) |
| POST `/configuracion/fases/{fase}/entregables` | `configuracion.fases.entregables.store` | `configurar-fases` | Añade un entregable |
| DELETE `/configuracion/fases/{fase}/entregables/{clave}` | `configuracion.fases.entregables.destroy` | `configurar-fases` | Quita un entregable |

Una membresía de otro proyecto en la URL da 404 (*binding* con ámbito). Una fase o una clave inexistente también da 404.

## Matriz (amplía la de la spec 002)

| Habilidad | Superadmin | Gerente asignado | Aprobador | Miembro | Otro |
|---|---|---|---|---|---|
| `viewAny` | sí | sí | sí | sí | sí (lista vacía) |
| `view` | sí | sí | sí | sí | no |
| `create` | sí | no | no | no | no |
| `administrar` | sí, si no está archivado | no | no | no | no |
| `update` | no | sí, si no está archivado | no | no | no |
| `aprobar` | no | no | sí | no | no |
| `configurar-fases` | sí | no | no | no | no |

## Para las specs de fase (004 a 009)

- Antes de gestionar, autoriza con `update`; antes de aprobar, con `aprobar`.
- Para marcar un entregable obligatorio, llama a `app(Fases::class)->marcarEntregable($autor, $proyecto, 'acta-de-constitucion', true)`. La clave es el *slug* del nombre configurado.
- Para saber qué falta, usa `app(Fases::class)->entregablesPendientes($proyecto)`.
