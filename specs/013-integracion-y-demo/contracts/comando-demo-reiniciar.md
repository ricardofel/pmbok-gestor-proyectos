# Contrato: `php artisan demo:reiniciar`

**Propósito**: devolver la base de datos al estado inicial de la demo (FR-005).

## Uso

```bash
docker compose exec app php artisan demo:reiniciar          # pide confirmación
docker compose exec app php artisan demo:reiniciar --force  # sin preguntar (ensayos, CI)
```

## Comportamiento

1. Sin `--force`, avisa de que **borra todos los datos** y pide confirmación; si la respuesta es «no», termina con código 1 sin tocar nada.
2. Borra la base de la conexión `mongodb`, vuelve a migrar y ejecuta `DemoSeeder`.
3. Al terminar imprime el resumen: los usuarios creados por rol, los proyectos por fase y salud, el tiempo empleado y la ruta del README con los usuarios de prueba.
4. Código de salida 0 si todo salió bien; distinto de 0 si falla la migración o la siembra, con el error.

## Lo que no hace

- No comprueba el entorno: por decisión del usuario, en producción tampoco se bloquea. El README advierte de forma visible que no se usa en producción.
- No toca SonarQube, Prometheus, Grafana ni Mailpit.

## Pruebas

`tests/Feature/Demo/ReiniciarDemoTest.php` comprueba:

- que dos ejecuciones seguidas dejan los mismos conteos;
- que un proyecto creado a mano desaparece tras el reinicio;
- que sin `--force`, contestando «no», nada cambia.
