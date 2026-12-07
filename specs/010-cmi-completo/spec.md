# Spec 010: CMI completo (recorte de entrega)

**Rama**: `feat/010-cmi-completo` · **Fecha**: 2026-12-07 · **Issue**: #14

La especificación completa (15 indicadores, metas y umbrales configurables, tendencias y registro manual de satisfacción y capacitación) se escribió en la rama `feat/010-especificacion-completa-antigua`. Por tiempo, el equipo entrega este recorte.

## Qué entra

1. **CMI de proyecto en las 4 perspectivas** (CU-30), con los datos que ya crean las fases:
   - **Financiera**: CPI con semáforo, VAC y EAC frente a BAC del último corte de valor ganado.
   - **Cliente e interesados**: entregables aceptados, incidentes abiertos e interesados registrados.
   - **Procesos internos**: SPI con semáforo, cambios aprobados y rechazados, y riesgos altos abiertos.
   - **Aprendizaje y crecimiento**: lecciones aprendidas y personas en el equipo.

   Sin corte de valor ganado, los índices salen «Sin datos todavía».
2. **CMI de portafolio** (CU-31): ranking de salud de los proyectos activos, de peor a mejor, con enlace a su CMI, y presupuesto total aprobado (líneas base de costo vigentes) frente al costo real registrado.
3. **Exportar a PDF** (CU-32): botón «Imprimir o guardar en PDF» en los dos cuadros. El navegador imprime la página sin la navegación (estilos `@media print` en `resources/css/tema.css`).

## Qué queda fuera

- CU-06: los umbrales siguen en `config/indicadores.php` y no se editan desde la aplicación.
- Las tendencias en el tiempo, la exportación a Excel y el registro manual de satisfacción y capacitación.

## Diseño

- `App\Services\CuadroDeMando` calcula las perspectivas, el ranking y el presupuesto al vuelo, como el CMI básico de la 005. No hay modelos ni colecciones nuevas.
- `CmiController` pasa esos datos a `cmi/proyecto` y `cmi/portafolio` (parciales `cmi/_perspectivas` y `cmi/_imprimir`).
- Pruebas: `tests/Feature/Cmi/CuadroDeMandoTest.php`.
