# Guía de validación: Portafolio de proyectos y motor de fases

Requisitos: el entorno de las specs 001 y 002 en marcha y un Superadmin creado (`docker compose exec app php artisan usuarios:crear-superadmin`). Antes, aplica las migraciones nuevas, que traen la lista de entregables por defecto:

```bash
docker compose exec app php artisan migrate
```

## 1. Personas

Como Superadmin, en «Usuarios», da de alta a «Gerente Uno» (rol Gerente de proyecto), a «Sponsor» (sin rol global) y a «Dev» (sin rol global). Saca sus enlaces del registro (ver `README.md`, «Primer acceso») y elige sus contraseñas.

## 2. Registrar y portafolio (historia 1)

1. En «Proyectos», pulsa «Registrar proyecto» y crea «Proyecto A» con Gerente Uno. **Esperado**: su ficha está en Inicio, «En curso», con «Acta de constitución» y «Registro de interesados» pendientes.
2. En el portafolio, filtra por fase Inicio y por Gerente Uno. **Esperado**: sale «Proyecto A».

## 3. Equipo (historia 3)

Entra como Gerente Uno, abre «Proyecto A» y añade a Sponsor como Aprobador y a Dev como Miembro. **Esperado**: los dos aparecen en el equipo. Intenta añadirte a ti mismo. **Esperado**: error junto al campo.

## 4. Avance de fase (historia 2)

1. Como Gerente Uno, pulsa «Proponer avance». **Esperado**: error con los 2 entregables pendientes.
2. Marca los 2 entregables y propón el avance. **Esperado**: «Esperando aprobación».
3. Entra como Sponsor, abre «Proyecto A» y rechaza con el comentario «Falta revisar el acta». **Esperado**: sigue en Inicio, «En curso», con el rechazo en el historial.
4. Como Gerente Uno, propón otra vez; como Sponsor, aprueba con «Conforme». **Esperado**: el proyecto pasa a Planificación con sus 4 entregables pendientes, y el historial de Inicio muestra la fecha, a Sponsor y «Conforme».
5. Como Dev, abre el proyecto. **Esperado**: lo ve, sin botones de gestión ni de decisión.

## 5. Configuración (historia 4)

Como Superadmin, en «Configurar fases», añade a Planificación «Plan de comunicaciones» (dominio Interesados). **Esperado**: «Proyecto A», que ya está en Planificación, no cambia; un proyecto que llegue después a Planificación sí lo tiene.

## 6. Bitácora

Como Superadmin, abre «Bitácora» y filtra por tipo «proyecto». **Esperado**: el alta, los entregables marcados, las propuestas, el rechazo y la aprobación, con sus comentarios.

## 7. Calidad

```bash
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pest --coverage
```
