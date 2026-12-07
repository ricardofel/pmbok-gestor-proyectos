# Contrato: comentario del PR

Un comentario por PR. La primera línea es la marca oculta que permite encontrarlo y editarlo:

```markdown
<!-- ci-016:comentario -->
## ✅ Cadena de calidad: correcta        (o ❌ Cadena de calidad: con fallos)

| Paso | Resultado |
|---|---|
| Formato (Pint) | ✅ correcto |
| Análisis estático (Larastan) | ✅ correcto |
| Tests con cobertura (Pest) | ✅ correcto |
| Quality Gate (SonarQube) | ✅ correcto |

**Tests:** 9 pasan, 0 fallan, 0 omitidos (de 9) · **Cobertura de líneas:** 100.0 %
**Quality Gate:** ✅ aprobado (OK)

| Condición | Umbral | Valor | Estado |
|---|---|---|---|
| Cobertura | < 80 falla | 100.0 | ✅ |
| ... | ... | ... | ... |

📄 [Informe completo (artefacto de la ejecución)](<artifact-url>) · [Ejecución](<run-url>)

<sub>Commit abc1234 · SonarQube efímero: el servidor ya no existe; el informe adjunto conserva el resultado (DE-12).</sub>
```

Valores posibles de cada paso: `✅ correcto`, `❌ falla`, `⏭️ no se ejecutó`, `⚪ cancelado`.

Estados del Quality Gate: `✅ aprobado (OK)`, `❌ no aprobado (ERROR)`, `⚪ sin datos` (el análisis no llegó a terminar).

Si no hay enlace al artefacto (la subida falló), el comentario enlaza solo la ejecución.
