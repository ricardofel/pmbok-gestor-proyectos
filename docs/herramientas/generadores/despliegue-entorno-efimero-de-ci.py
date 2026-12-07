"""Despliegue - Entorno efímero de CI (vista física)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, hueco_para, titulo
from componentes import nodo, contenedor, camino
from paleta import VERDE, VERDE_B, AMARILLO, AMARILLO_B, AZUL, AZUL_B, BLANCO, NEGRO, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "04-vista-fisica" / "despliegue-entorno-efimero-de-ci.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
NODOS = {n["id"]: n for n in A["despliegue"]["nodos"]}   # los nombres salen del JSON, sin abreviar


def nombre_y_puerto(ident):
    """Separa el puerto que el JSON lleva en el nombre del nodo (S-02): «grafana (efímero) :3000»."""
    base, sep, puerto = NODOS[ident]["nombre"].rpartition(" :")
    return (base, ":" + puerto) if sep else (NODOS[ident]["nombre"], "")

TITULO_STR = "Despliegue: Entorno efímero de CI"
SUBTITULO = "Vista física - Diagrama de despliegue UML"

# GitHub a la derecha del Runner, separado lo justo para que «HTTPS (API)» quepa entre ambos bordes
GH_X = 40 + 785 + hueco_para("HTTPS (API)")
ANCHO, ALTO = GH_X + 200 + 40, 680

d = Diagrama("dep-ci", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

# GitHub (external system) - arriba derecha
nodo(d, "github", "«external system»\n<b>GitHub</b>",
     GH_X, 70, 200, 90, GRIS, GRIS_B, tam=10, fuente=12)

# Runner de GitHub Actions (execution environment)
nodo(d, "runner", "«execution environment»\n<b>Runner de GitHub Actions</b>\n· GitHub Actions  · Análisis estático  · Pruebas automatizadas",
     40, 70, 785, 570, AMARILLO, AMARILLO_B, tam=16, fuente=12)

# Contenedores dentro del runner
contenedor(d, "app-ci",   NODOS["app-ci"]["nombre"], "",  # sin puerto: P-07 pendiente
            80,  175, 185, 65, AZUL,     AZUL_B)
contenedor(d, "mongo-ci", NODOS["mongo-ci"]["nombre"], ":27017", 80,  270, 185, 65, AMARILLO, AMARILLO_B)
contenedor(d, "sonar-ci", *nombre_y_puerto("sonar-ci"),  80,  365, 185, 65, GRIS,     GRIS_B)
contenedor(d, "prom-ci",  NODOS["prom-ci"]["nombre"], ":9090",  340, 175, 185, 65, VERDE,    VERDE_B)
contenedor(d, "graf-ci",  *nombre_y_puerto("graf-ci"),  340, 270, 185, 65, VERDE,    VERDE_B)
contenedor(d, "k6-ci",    NODOS["k6-ci"]["nombre"], "",       340, 365, 185, 65, VERDE,    VERDE_B,
           extra="Prueba de carga")
# Renderizador de imágenes de Grafana (DE-16) a la derecha de grafana: su enlace es recto
contenedor(d, "render-ci", NODOS["render-ci"]["nombre"], ":8081", 600, 270, 185, 65, VERDE, VERDE_B)

# Caminos de comunicación
camino(d, "c1", "runner",  "github",   "HTTPS (API)",               (1, 0.079), (0, 0.5))  # alinea y de salida con y=115 de github
camino(d, "c2", "k6-ci",   "app-ci",   "HTTP",                      (0, 0.5), (1, 0.5))
camino(d, "c3", "app-ci",  "mongo-ci", "TCP :27017",                (0.5, 1), (0.5, 0))
camino(d, "c4", "prom-ci", "app-ci",   "HTTP (pull)",               (0, 0.5), (1, 0.5))
camino(d, "c5", "graf-ci", "prom-ci",  "HTTP :9090",                (0.5, 0), (0.5, 1))
camino(d, "c6", "graf-ci", "render-ci", "HTTP :8081",               (1, 0.5), (0, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
