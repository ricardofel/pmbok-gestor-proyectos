"""Despliegue - Entorno local con Docker Compose (vista física)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, titulo
from componentes import nodo, contenedor, camino
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, BLANCO, NEGRO, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "04-vista-fisica" / "despliegue-entorno-local-con-docker-compose.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Despliegue: Entorno local con Docker Compose"
SUBTITULO = "Vista física - Diagrama de despliegue UML"

ANCHO, ALTO = 945, 680

d = Diagrama("dep-local", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

# Equipo del desarrollador (device)
nodo(d, "eq-dev", "«device»\n<b>Equipo del desarrollador</b>\n· Navegador web",
     40, 70, 865, 570, AZUL, AZUL_B, tam=18, fuente=12)

# Docker Engine local (execution environment)
nodo(d, "dock-local", "«execution environment»\n<b>Docker Engine (local)</b>",
     70, 130, 805, 480, BLANCO, NEGRO, tam=14, fuente=12)

# Contenedores
contenedor(d, "app-local",   "app",        "",  # sin puerto: P-07 pendiente
            110, 190, 185, 70, AZUL,     AZUL_B)   # solo lo que dice el JSON: sin texto extra
contenedor(d, "mongo-local", "mongodb",    ":27017", 110, 290, 185, 65, AMARILLO, AMARILLO_B)
contenedor(d, "sonar-local", "sonarqube",  ":9000",  110, 385, 185, 65, GRIS,     GRIS_B)
contenedor(d, "prom-local",  "prometheus", ":9090",  380, 190, 185, 65, VERDE,    VERDE_B)
contenedor(d, "graf-local",  "grafana",    ":3000",  380, 290, 185, 65, VERDE,    VERDE_B)
# Alertmanager (con su perfil de Compose, DE-18) a la derecha de prometheus; Mailpit (DE-15) bajo grafana
contenedor(d, "alert-local", "alertmanager", ":9093", 650, 190, 185, 65, VERDE,    VERDE_B)
contenedor(d, "mail-local",  "mailpit",    ":1025",  380, 385, 185, 65, GRIS,     GRIS_B)

# Caminos de comunicación
camino(d, "c1", "app-local",   "mongo-local",  "TCP :27017",  (0.5, 1), (0.5, 0))
camino(d, "c2", "prom-local",  "app-local",    "HTTP (pull)", (0, 0.5), (1, 0.464))  # 0.464=32.5/70: alinea y con prom h=65
camino(d, "c3", "graf-local",  "prom-local",   "HTTP :9090",  (0.5, 0), (0.5, 1))
camino(d, "c4", "prom-local",  "alert-local",  "HTTP :9093",  (1, 0.5), (0, 0.5))
# alertmanager baja por la columna vacía y entra por la derecha de mailpit; app baja por el hueco entre columnas
camino(d, "c5", "alert-local", "mail-local",   "SMTP :1025",  (0.5, 1), (1, 0.5), puntos=[(742.5, 417.5)])
camino(d, "c6", "app-local",   "mail-local",   "SMTP :1025",  (1, 0.786), (0, 0.5), puntos=[(337.5, 245), (337.5, 417.5)])

d.guardar(SALIDA)
print("Generado", SALIDA)
