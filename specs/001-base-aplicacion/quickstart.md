# Validación rápida: Base de la aplicación (spec 001)

Cómo comprobar de punta a punta que la spec funciona. Comandos y variables en [contracts/comandos-desarrollo.md](contracts/comandos-desarrollo.md); respuestas de la página en [contracts/pagina-estado.md](contracts/pagina-estado.md).

## Requisitos

- Docker Desktop (o Docker Engine con Compose) en marcha y git. Nada más: ni PHP ni Composer.

## Escenarios

1. **Arranque en un clon limpio (Historia 1, SC-001)**
   - `git clone … && cd pmbok-gestor-proyectos && docker compose up -d`
   - Esperado: `docker compose ps` muestra `app` y `mongodb` en marcha; existe `.env` con `APP_KEY` y existe `vendor/`.
2. **Página de estado con la base de datos disponible (Historia 2, SC-002)**
   - Abrir <http://localhost:8000> en el navegador.
   - Esperado: redirige a `/estado`, que dice «Base de datos: conectada» y «Todo funciona».
3. **Página de estado con la base de datos caída (Historia 2)**
   - `docker compose stop mongodb` y recargar la página.
   - Esperado: «Base de datos: no disponible», «Servicio degradado» y código 503 (`curl -i http://localhost:8000/estado`). Sin cadenas de conexión ni trazas.
   - `docker compose start mongodb` y recargar: vuelve a «conectada» en unos segundos sin reiniciar `app`.
4. **Herramientas de calidad (Historia 3, SC-003)**
   - `docker compose exec app vendor/bin/pint --test`
   - `docker compose exec app vendor/bin/phpstan analyse`
   - `docker compose exec app vendor/bin/pest`
   - Esperado: las tres terminan con código 0.
5. **Los datos se conservan (FR-003)**
   - `docker compose exec mongodb mongosh pmbok --quiet --eval "db.prueba.insertOne({ok: 1})"`, luego `docker compose down && docker compose up -d`, y `docker compose exec mongodb mongosh pmbok --quiet --eval "db.prueba.countDocuments()"`.
   - Esperado: `1`. Limpieza: `docker compose exec mongodb mongosh pmbok --quiet --eval "db.prueba.drop()"`.
6. **Sin internet (SC-005)**
   - Con el entorno ya descargado una vez, desconectar la red, `docker compose down && docker compose up -d` y abrir la página de estado.
   - Esperado: funciona igual.
