"""Despliegue - Entorno objetivo de producción (fuera de los 3 días) (vista física)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, titulo
from componentes import nodo, contenedor, camino
from paleta import GRIS, GRIS_B, BLANCO, NEGRO

SALIDA = Path(__file__).resolve().parents[2] / "04-vista-fisica" / "despliegue-entorno-objetivo-de-produccion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Despliegue: Entorno objetivo de producción (fuera de los 3 días)"
SUBTITULO = "Vista física - Diagrama de despliegue UML"

ANCHO, ALTO = 1050, 760

d = Diagrama("dep-prod", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

# Equipo del usuario (device) — izquierda
nodo(d, "eq-usr", "«device»\n<b>Equipo del usuario</b>\n· Navegador web",
     40, 70, 190, 110, GRIS, GRIS_B, tam=14, fuente=11)

# GitHub (external system)
nodo(d, "github-p", "«external system»\n<b>GitHub</b>",
     800, 70, 200, 90, GRIS, GRIS_B, tam=10, fuente=12)

# Host de producción (device) — OOS
nodo(d, "host-prod", "«device»\n<b>Host de producción</b>\n(entorno objetivo · fuera de los 3 días)",
     280, 70, 500, 650, GRIS, GRIS_B, tam=18, fuente=12)

# Docker Engine producción (execution environment)
nodo(d, "dock-prod", "«execution environment»\n<b>Docker Engine (producción)</b>",
     300, 150, 460, 540, BLANCO, GRIS_B, tam=12, fuente=11)

# Contenedores
contenedor(d, "app-prod",   "app",             ":443",  330, 200, 175, 65, GRIS, GRIS_B)
contenedor(d, "mongo-prod", "mongodb",         ":27017",330, 290, 175, 65, GRIS, GRIS_B)
contenedor(d, "prom-prod",  "prometheus",      ":9090", 330, 380, 175, 65, GRIS, GRIS_B)
contenedor(d, "graf-prod",  "grafana",         ":3000", 330, 470, 175, 65, GRIS, GRIS_B)
contenedor(d, "alert-prod", "alertmanager (OOS)",":9093",575, 380, 175, 65, GRIS, GRIS_B)
contenedor(d, "run-auto",   "Runner autohospedado (OOS)","",575, 200, 175, 65, GRIS, GRIS_B)

# Caminos de comunicación
camino(d, "c1", "eq-usr",    "app-prod",   "HTTP",                        (1, 0.5), (0, 0.5))
camino(d, "c2", "app-prod",  "mongo-prod", "TCP :27017",                  (0.5, 1), (0.5, 0))
camino(d, "c3", "prom-prod", "app-prod",   "HTTP (pull)",                 (0, 0.5), (0, 0.5), puntos=[(270, 412.5), (270, 232.5)])  # rodea mongo-prod por la izquierda
camino(d, "c4", "graf-prod", "prom-prod",  "HTTP :9090",                  (0.5, 0), (0.5, 1))
camino(d, "c5", "prom-prod", "alert-prod", "HTTP :9093",                  (1, 0.5), (0, 0.5))
camino(d, "c6", "run-auto",  "github-p",   "HTTPS (saliente)",            (1, 0.5), (0, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
