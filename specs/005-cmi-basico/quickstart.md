# Quickstart: validar el CMI básico (spec 005)

## Requisitos

- La aplicación en marcha (`docker compose up -d`) con las migraciones de la 003 aplicadas (`php artisan migrate`).
- Un Superadmin, dos gerentes (A y B), un Aprobador y un Miembro, creados como en el quickstart de la 003.

## 1. Pruebas automáticas

```bash
docker compose exec app vendor/bin/pest tests/Feature/Cmi
```

Resultado esperado: todas en verde.

## 2. Datos de prueba

Con `php artisan tinker`, deja tres proyectos:

- **P-verde**: del gerente A, en Inicio desde hace 5 días, con 1 de 2 entregables completos.
- **P-amarillo**: del gerente A, en Planificación desde hace 40 días.
- **P-rojo**: del gerente B, en Ejecución desde hace 10 días, esperando aprobación desde hace 8.

Ajusta `fases.{posición}.fecha_inicio` y `fases.{posición}.propuesta` con fechas ISO 8601 en UTC.

## 3. CMI de proyecto

1. Entra como gerente A y abre la ficha de P-verde. Pulsa «Cuadro de mando». Comprueba:
   - la fase Inicio y «5 días»;
   - «1 de 2 (50 %)», con el pendiente por nombre;
   - la salud verde, con su texto.
2. Abre el CMI de P-amarillo. Los días en la fase y la salud salen en amarillo, con los umbrales «amarillo desde 30, rojo desde 60».
3. Entra como Superadmin y abre el CMI de P-rojo. Los días esperando aprobación (8) y la salud salen en rojo.
4. Como Aprobador o Miembro de P-verde, abre `/proyectos/{id}/cmi`. Respuesta: **403**. La ficha no muestra el enlace.

## 4. CMI de portafolio

1. Como Superadmin, entra en «Cuadro de mando» del menú. Comprueba:
   - 3 proyectos;
   - 1 en Inicio, 1 en Planificación y 1 en Ejecución;
   - gerente A con 2 proyectos (1 en alerta) y gerente B con 1 (1 en alerta);
   - 1 verde, 1 amarillo y 1 rojo.
2. En las alertas, P-rojo aparece antes que P-amarillo, cada uno con su motivo. El enlace abre su CMI.
3. Como gerente A, abre `/cmi`. Respuesta: **403**. El menú no muestra el enlace.
