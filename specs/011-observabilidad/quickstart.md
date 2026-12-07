# Guía de validación: Observabilidad (spec 011)

Cómo comprobar la spec de punta a punta. Requisitos: Docker Desktop (Compose 2.24 o superior) y Git Bash en Windows. Los contratos están en [contracts/](contracts/) y los formatos en [data-model.md](data-model.md).

## 1. Pruebas automáticas

```bash
docker compose exec app vendor/bin/pest --filter=Metricas      # registro, exposición, acceso y seeder
docker compose exec app vendor/bin/pest --coverage             # la cobertura de app/ sigue ≥ 80 %
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pint --test
python -m unittest discover -s .github/scripts/tests -v        # informe y medición de CI
```

**Esperado**: todo en verde.

## 2. Métricas en local (Historia 1)

```bash
docker compose up -d --wait
curl -s http://localhost:8000/metrics | head -5          # formato de Prometheus
```

- Prometheus (<http://localhost:9090/targets>): el objetivo `app` aparece **UP** (con la 015 sola salía caído).
- Desde fuera de las redes permitidas, 404:

  ```bash
  docker compose exec app php artisan tinker --execute="echo app(\Illuminate\Contracts\Http\Kernel::class)->handle(\Illuminate\Http\Request::create('/metrics','GET',[],[],[],['REMOTE_ADDR'=>'8.8.8.8']))->getStatusCode();"
  ```

  **Esperado**: `404`.

## 3. Carga local y panel (Historia 1, SC-001 y SC-002)

```bash
bash .github/scripts/prueba-carga.sh
```

**Esperado**:
- en menos de 2 minutos, k6 imprime el resumen y deja `coverage/rendimiento/k6-resumen.json`;
- en Grafana (<http://localhost:3000>, `admin`/`admin`), la carpeta «PMBOK» tiene «Rendimiento de la aplicación», que en menos de 1 minuto muestra las 4 gráficas con datos;
- para ver subir la tasa de errores, para MongoDB (`docker compose stop mongodb`), abre <http://localhost:8000/estado> varias veces (responde 503) y vuelve a arrancarlo (`docker compose start mongodb`). La gráfica solo cuenta respuestas `5..`; un 404 o un 403 no son errores del servidor.

Para comprobar el recuento (SC-002), compara `http_reqs` del resumen de k6 con el aumento de `sum(pmbok_http_duracion_segundos_count)` en Prometheus durante la carga. Es lo mismo que hace el paso de CI de la sección 4.

## 4. Entorno temporal como en CI, en local (Historia 2, FR-021)

```bash
.github/scripts/entorno-rendimiento.sh arrancar
PROYECTO_COMPOSE=pmbok-ci bash .github/scripts/prueba-carga.sh
python .github/scripts/rendimiento_ci.py medir
.github/scripts/entorno-rendimiento.sh bajar
```

**Esperado**:
- `coverage/informe/rendimiento.json` con `estado: "ok"`, las 4 métricas y `diferencia_recuento_pct` ≤ 1;
- `coverage/rendimiento/panel-rendimiento.png` con el panel de la ventana de la carga;
- después de `bajar`, `docker compose -p pmbok-ci ps -a` no lista nada.

## 5. En un PR (Historias 2 y 3, SC-003 y SC-004)

Abre el PR de esta spec hacia `main`.

**Esperado**:
- el job `Análisis estático, tests y SonarQube` ejecuta los pasos nuevos («Entorno de rendimiento», «Prueba de carga», «Métricas y captura», «Bajar el entorno de rendimiento»);
- el comentario del PR tiene la fila «Rendimiento (entorno, carga y métricas)» y la sección «Rendimiento» con las 4 métricas y el enlace «Captura del panel de Grafana»; el enlace descarga `panel-rendimiento`;
- los pasos de rendimiento suman menos de 5 minutos (`gh run view <id>`).

Casos en rojo (en un PR de prueba, sin fusionar):
- **El entorno no arranca**: rompe el healthcheck de `app` en `docker-compose.ci.yml`. El job falla y la sección dice «⚠️ No se midió: el entorno temporal no arrancó».
- **La carga no puede iniciar sesión**: cambia `CARGA_CLAVE` en el paso de la carga. k6 falla por el umbral `inicio_sesion` y el job falla.

## 6. Limpieza

```bash
.github/scripts/entorno-rendimiento.sh bajar
docker compose exec app php artisan tinker --execute="App\Models\Usuario::where('correo','carga@pmbok.test')->exists()"
```

El usuario y los proyectos de la carga quedan en tu base local. Para quitarlos, `php artisan demo:reiniciar` cuando la 013 esté en `main`, o bórralos desde la gestión de usuarios y proyectos.
