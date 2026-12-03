"""Despliegue - Entorno objetivo de producción (fuera de los 3 días) (vista física)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, hueco_para, titulo
from componentes import nodo, contenedor, camino
from paleta import GRIS, GRIS_B, BLANCO, NEGRO

SALIDA = Path(__file__).resolve().parents[2] / "04-vista-fisica" / "despliegue-entorno-objetivo-de-produccion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Despliegue: Entorno objetivo de producción (fuera de los 3 días)"
SUBTITULO = "Vista física - Diagrama de despliegue UML"

NODOS = {n["id"]: n for n in A["despliegue"]["nodos"]}
ENLACES = {(e["de"], e["a"]): e["protocolo"] for e in A["despliegue"]["enlaces"]}

WK, HK = 175, 65                                          # contenedor
HXK = hueco_para("HTTP (pull)", "HTTP :9093") + 10        # entre columnas de contenedores
HYK = 50                                                  # entre filas de contenedores
HOST_X, HOST_Y = 300, 70
DOCK_X, DOCK_Y = HOST_X + 20, HOST_Y + 75                 # bajo el título de tres líneas del host
# Docker Engine: tres columnas de contenedores. app, mongodb y sonarqube en la primera; prometheus a la derecha
# de app (recta) con grafana debajo (recta) y alertmanager a su derecha (recta).
CELDA = {"app-prod": (0, 0), "mongo-prod": (0, 1), "sonar-prod": (0, 2),
         "prom-prod": (1, 0), "graf-prod": (1, 1), "alert-prod": (2, 0)}
cx = [DOCK_X + 30 + i * (WK + HXK) for i in range(3)]
cy = [DOCK_Y + 50 + j * (HK + HYK) for j in range(3)]
DOCK_W = cx[-1] + WK + 30 - DOCK_X
DOCK_H = cy[-1] + HK + 30 - DOCK_Y
# Runner autohospedado: «execution environment» dentro del host, fuera de Docker Engine, debajo de él; su enlace
# con Docker Engine es vertical y el de GitHub sale en horizontal hacia la derecha.
RUN_X, RUN_Y, RUN_W, RUN_H = DOCK_X + 30, DOCK_Y + DOCK_H + 70, 300, 80
HOST_W = DOCK_W + 40
HOST_H = RUN_Y + RUN_H + 25 - HOST_Y
GH_X, GH_Y = HOST_X + HOST_W + 170, RUN_Y - 5
USR_X, USR_Y = 40, cy[0] - 20

d = Diagrama("dep-prod", TITULO_STR, GH_X + 200 + 40, HOST_Y + HOST_H + 40)
titulo(d, TITULO_STR, SUBTITULO)


def titulo_nodo(ident):
    n = NODOS[ident]
    return f"«{n['estereotipo']}»<br><b>{n['nombre']}</b>"


nodo(d, "eq-usr", titulo_nodo("equipo-usuario") + "".join(f"<br>· {a}" for a in NODOS["equipo-usuario"]["artefactos"]),
     USR_X, USR_Y, 190, 110, GRIS, GRIS_B, tam=14, fuente=11)
nodo(d, "github-p", titulo_nodo("github"), GH_X, GH_Y, 200, 90, GRIS, GRIS_B, tam=10, fuente=12)
nodo(d, "host-prod", titulo_nodo("host-prod"),   # nombre completo del JSON, sin partirlo
     HOST_X, HOST_Y, HOST_W, HOST_H, GRIS, GRIS_B, tam=18, fuente=12)
nodo(d, "dock-prod", titulo_nodo("docker-prod"), DOCK_X, DOCK_Y, DOCK_W, DOCK_H, BLANCO, GRIS_B, tam=12, fuente=11)
# Sin puerto en app: P-07 sigue pendiente. Los demás, por defecto (S-02).
# sonarqube y grafana traen su puerto en el nombre del JSON (S-02): se separa para dibujarlo igual que los demás.
PUERTO = {"app-prod": "", "mongo-prod": ":27017", "prom-prod": ":9090", "alert-prod": ":9093"}
for ident, (c, f) in CELDA.items():
    base, sep, puerto = NODOS[ident]["nombre"].rpartition(" :")
    nombre, puerto = (base, ":" + puerto) if sep else (NODOS[ident]["nombre"], PUERTO[ident])
    contenedor(d, ident, nombre, puerto, cx[c], cy[f], WK, HK, GRIS, GRIS_B)
nodo(d, "run-auto", titulo_nodo("runner-auto")
     + "".join(f"<br>· {A.componente(c)['nombre']}" for c in NODOS["runner-auto"]["componentes"]),
     RUN_X, RUN_Y, RUN_W, RUN_H, GRIS, GRIS_B, tam=10, fuente=11)

# Caminos de comunicación (arquitectura.json), todos rectos
camino(d, "c1", "eq-usr",    "app-prod",   ENLACES[("equipo-usuario", "app-prod")], *d.enlace_h("eq-usr", "app-prod"))
camino(d, "c2", "app-prod",  "mongo-prod", ENLACES[("app-prod", "mongo-prod")],     *d.enlace_v("app-prod", "mongo-prod"))
camino(d, "c3", "prom-prod", "app-prod",   ENLACES[("prom-prod", "app-prod")],      *d.enlace_h("prom-prod", "app-prod"))
camino(d, "c4", "graf-prod", "prom-prod",  ENLACES[("graf-prod", "prom-prod")],     *d.enlace_v("graf-prod", "prom-prod"))
camino(d, "c5", "prom-prod", "alert-prod", ENLACES[("prom-prod", "alert-prod")],    *d.enlace_h("prom-prod", "alert-prod"))
camino(d, "c6", "run-auto",  "github-p",   ENLACES[("runner-auto", "github")],      *d.enlace_h("run-auto", "github-p"))
camino(d, "c7", "run-auto",  "dock-prod",  ENLACES[("runner-auto", "docker-prod")], *d.enlace_v("run-auto", "dock-prod"))

d.guardar(SALIDA)
print("Generado", SALIDA)
