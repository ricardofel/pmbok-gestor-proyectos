# Contrato: rendimiento en el workflow y en el comentario del PR

Amplía los contratos de la 016 (`specs/016-workflow-ci/contracts/workflow-ci.md` y `comentario-pr.md`) sin cambiar lo que ya definen.

## Pasos nuevos del job `calidad`

Van después del paso 8 (SonarQube) y antes del informe. El nombre del job y del check no cambia. `timeout-minutes` pasa de 20 a 30.

| # | Paso (id) | Paso del JSON | Comando | Se ejecuta si |
|---|---|---|---|---|
| 8a | `entorno` | Levantar entorno efímero | `.github/scripts/entorno-rendimiento.sh arrancar` | no cancelado y `composer` correcto |
| 8b | `carga` | Ejecutar prueba de carga | `PROYECTO_COMPOSE=pmbok-ci .github/scripts/prueba-carga.sh` | no cancelado y `entorno` correcto |
| 8c | `metricas` | Recoger métricas; capturar el panel | `python3 .github/scripts/rendimiento_ci.py medir` | no cancelado y `carga` correcto |
| 8d | `captura` | idem | `actions/upload-artifact` → `panel-rendimiento` (`coverage/rendimiento/`) | no cancelado y existe la captura |
| 8e | Bajar el entorno | - | `.github/scripts/entorno-rendimiento.sh bajar` | siempre |

El paso de informe (9) recibe además `PASO_ENTORNO`, `PASO_CARGA` y `PASO_METRICAS`. El de comentario (11) recibe `ENLACE_CAPTURA: ${{ steps.captura.outputs.artifact-url }}`.

**Resultado**: el job falla también si falla 8a, 8b u 8c (FR-015). Las cifras no lo hacen fallar por sí solas (FR-016).

## Sección nueva del comentario

Una fila más en la tabla de pasos:

```markdown
| Rendimiento (entorno, carga y métricas) | ✅ correcto |
```

El resultado de esa fila es el peor de `entorno`, `carga` y `metricas`.

Después de la línea del Quality Gate y de su tabla de condiciones:

```markdown
### Rendimiento (carga de 60 s con 10 usuarios)

| Métrica | Valor |
|---|---|
| Latencia p95 | 182 ms |
| Tasa de errores (5xx) | 0.00 % (0 de 3912) |
| Peticiones por segundo | 54.8 |
| Memoria por petición (p95) | 6.1 MiB |

Peticiones contadas por la app: 3912 de 3912 enviadas (diferencia 0.0 %).

🖼️ [Captura del panel de Grafana]({{ENLACE_CAPTURA}})
```

La duración del título es la que midió k6; sin su resumen, la de la ventana, que incluye el arranque del contenedor.

Casos:

- Sin `rendimiento.json` (el entorno no arrancó o la carga no se ejecutó): `### Rendimiento` seguido de `⚠️ No se midió: <motivo según los pasos>` (por ejemplo «el entorno temporal no arrancó»).
- `estado: "error"`: las cifras que haya, `-` en las que falten, y `⚠️ <motivo>`.
- Sin enlace a la captura (no se generó o no se pudo adjuntar): `⚠️ La captura del panel no está disponible.` en lugar del enlace.

El resumen de la ejecución (`GITHUB_STEP_SUMMARY`) y `resumen.md` incluyen la misma sección. La marca `<!-- ci-016:comentario -->` no cambia: sigue habiendo un solo comentario por PR.
