# Research: CMI básico (spec 005)

## R1. Indicadores calculados al abrir el cuadro, sin guardarlos

- **Decisión**: `App\Services\Indicadores` calcula los indicadores en cada petición a partir de `proyectos` (fase, estado, fechas embebidas y entregables) y `usuarios` (nombre del gerente). No se crea ninguna colección.
- **Por qué**: FR-012 pide que las cifras coincidan siempre con los registros, y el volumen del proyecto académico (decenas de proyectos) se calcula en milisegundos. Una copia materializada podría quedar desfasada.
- **Alternativas**: una colección `indicadores` actualizada por eventos (más piezas y riesgo de desfase); un `aggregate` de MongoDB (más difícil de leer y de probar, sin ganancia a esta escala).

## R2. Umbrales por defecto en `config/indicadores.php`

- **Decisión**: los umbrales por defecto viven en `config/indicadores.php`:
  - días en la fase: amarillo desde 30, rojo desde 60;
  - días esperando aprobación: amarillo desde 3, rojo desde 7.
  El servicio los lee siempre de ahí. La comparación es «mayor o igual que el umbral».
- **Por qué**: FR-005 pide los umbrales por defecto en un solo sitio. La spec 010 (CU-06) los hará configurables por el Superadmin cambiando solo de dónde los lee el servicio. 30 días es una fase de un mes, lo habitual en un proyecto académico de un semestre; 60, el doble. Una decisión de avance no debería esperar más de una semana laboral.
- **Alternativas**: constantes en el servicio (habría que tocar código para la 010); una colección de umbrales ya en esta spec (es el alcance de la 010).

## R3. Salud general: el peor semáforo

- **Decisión**: la salud de un proyecto en curso es el semáforo de días en la fase; si espera aprobación, el peor entre ese y el de días esperando. Un archivado no tiene salud ni alerta. Un proyecto está en alerta si su salud es amarilla o roja. El motivo de la alerta es el indicador que la provoca.
- **Por qué**: es la regla más simple y explicable en la demo, y no oculta ningún indicador en rojo.
- **Alternativas**: una media ponderada (difícil de explicar y de probar); contar los entregables pendientes como alerta (al empezar una fase todos están pendientes, y sería ruido).

## R4. Días completos en UTC

- **Decisión**: los días son días naturales completos (`floor`) entre la fecha guardada (ISO 8601 en UTC, research R1 de la 003) y ahora. Una fecha que falte cuenta 0.
- **Por qué**: coincide con lo que guarda el motor de fases y es fácil de comprobar en las pruebas fijando la hora.

## R5. Barras en HTML y CSS hasta la spec 017

- **Decisión**: las distribuciones se dibujan en el servidor como barras en HTML y CSS (una tabla con la cifra en texto y una barra proporcional), sin JavaScript. El componente `graficas-cmi` con Chart.js se monta cuando la spec 017 traiga el empaquetado con Vite y la imagen tenga Node.
- **Por qué**: hoy la aplicación no compila recursos (el estilo mínimo va en `partials/estilos`) y la imagen no tiene Node. Las barras con la cifra en texto son accesibles y funcionan sin internet (FR-014).
- **Alternativas**: copiar Chart.js a `public/` a mano (sin control de versiones del paquete ni empaquetado); esperar a la 017 (bloquearía la 005).

## R6. Permisos

- **Decisión**: una habilidad nueva `verCmi` en `ProyectoPolicy` (Superadmin o gerente asignado, aunque esté archivado) y una Gate `ver-cmi-portafolio` (solo el Superadmin).
- **Por qué**: CU-30 tiene como actores al gerente y al Superadmin (en lectura, DE-08), y el ESC-02 deniega a quien no es el gerente asignado. CU-31 solo tiene al Superadmin. El Aprobador y el Miembro siguen viendo la ficha del proyecto (spec 003), pero no el cuadro.
