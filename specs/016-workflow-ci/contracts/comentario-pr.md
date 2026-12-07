# Contrato: comentario del PR

Un comentario por PR. La primera línea es la marca oculta que permite encontrarlo y editarlo:

```markdown
<!-- ci-016:comentario -->
## ✅ Cadena de calidad: correcta        (o ❌ Cadena de calidad: con fallos)

| Paso | Resultado |
|---|---|
| Dependencias (Composer) | ✅ correcto |
| Formato (Pint) | ✅ correcto |
| Análisis estático (Larastan) | ✅ correcto |
| Tests con cobertura (Pest) | ✅ correcto |
| Quality Gate (SonarQube) | ✅ correcto |

**Tests:** 17 pasan, 0 fallan, 0 omitidos (de 17) · **Cobertura de líneas:** 87.1 %
**Quality Gate:** ✅ aprobado (OK)

| Condición | Umbral (falla si) | Valor | Estado |
|---|---|---|---|
| Cobertura | < 80 | 87.5 | ✅ |
| ... | ... | ... | ... |

📄 [Informe completo (artefacto de la ejecución)](<artifact-url>) · [Ejecución](<run-url>)

(Las condiciones sobre código nuevo que SonarQube añade al Quality Gate también aparecen en la tabla.)

<sub>Commit abc1234 · SonarQube efímero: el servidor ya no existe; el informe adjunto conserva el resultado (DE-12).</sub>
```

Valores posibles de cada paso: `✅ correcto`, `❌ falla`, `⏭️ no se ejecutó`, `⚪ cancelado`.

Estados del Quality Gate: `✅ aprobado (OK)`, `❌ no aprobado (ERROR)`, `⚪ sin datos` (el análisis no llegó a terminar).

Si no hay enlace al artefacto (la subida falló), el comentario lo dice («⚠️ El informe no se pudo adjuntar») y enlaza la ejecución.

El mismo resumen, con las medidas y las incidencias, va al resumen de la ejecución en GitHub (`GITHUB_STEP_SUMMARY`) y a `resumen.md` del artefacto.
