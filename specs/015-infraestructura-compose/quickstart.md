# Guía rápida: validar la spec 015

Comprobaciones de aceptación. Se ejecutan desde la raíz del repositorio con Docker en marcha. Con el Compose de la 001 (antes de esta spec) fallan todas; con el de esta spec pasan todas.

## 1. Arranque (Historia 1, SC-001)

```bash
docker compose pull --ignore-buildable   # una vez, con internet
docker compose up -d
docker compose ps                         # 6 servicios; esperar a que todos digan (healthy)
```

SonarQube tarda de 1 a 3 minutos en pasar a `healthy`. Para esperar sin mirar: `docker compose up -d --wait`.

## 2. Grafana con Prometheus sin pasos manuales (Historia 2, SC-002)

```bash
curl -s -u admin:admin http://localhost:3000/api/datasources
# → un elemento: "name":"Prometheus","uid":"prometheus","isDefault":true,"url":"http://prometheus:9090"
curl -s -u admin:admin http://localhost:3000/api/datasources/uid/prometheus/health
# → "status":"OK"
curl -s -u admin:admin "http://localhost:3000/api/folders"
# → la carpeta "PMBOK" (uid pmbok)
```

## 3. Objetivos de Prometheus (Historia 2, SC-003)

```bash
curl -s http://localhost:9090/api/v1/targets
# → job "prometheus" con "health":"up"; job "app" con "health":"down" (hasta la spec 011)
```

También en <http://localhost:9090/targets>.

## 4. SonarQube (Historia 3)

```bash
curl -s http://localhost:9000/api/system/status
# → "status":"UP"
```

## 5. Persistencia (Historia 3, SC-004)

```bash
curl -s -u admin:admin -X POST "http://localhost:3000/api/folders" -H "Content-Type: application/json" -d '{"title":"Prueba 015"}'
curl -s -u admin:admin -X POST "http://localhost:9000/api/user_groups/create?name=prueba-015"
docker compose down && docker compose up -d --wait
curl -s -u admin:admin "http://localhost:3000/api/folders"                       # sigue "Prueba 015"
curl -s -u admin:admin "http://localhost:9000/api/user_groups/search?q=prueba-015" # sigue el grupo
```

Después, bórralos desde la interfaz (o con `down -v` si no te importa perder el resto del estado).

## 6. Mailpit (Historia 4, SC-006)

```bash
docker compose exec app php -r 'mail("x@example.com","Prueba 015","Hola");' 2>/dev/null || \
  docker compose exec mailpit sh -c 'printf "HELO x\r\nMAIL FROM:<a@example.com>\r\nRCPT TO:<b@example.com>\r\nDATA\r\nSubject: Prueba 015\r\n\r\nHola\r\n.\r\nQUIT\r\n" | nc localhost 1025'
curl -s http://localhost:8025/api/v1/messages   # → "Subject":"Prueba 015"
```

O abre <http://localhost:8025>.

## 7. Versiones fijas (SC-005)

```bash
docker compose config --images   # ninguna termina en :latest ni carece de etiqueta
```

## 8. Sin internet (FR-010)

Con las imágenes descargadas, desconecta la red y ejecuta `docker compose down && docker compose up -d --wait`: todo vuelve a quedar `healthy`. Los registros de Grafana no deben mostrar intentos de instalar complementos (`docker compose logs grafana | grep -i "plugin.install"` no devuelve nada).

## Al terminar

```bash
docker compose down      # conserva los volúmenes
```
