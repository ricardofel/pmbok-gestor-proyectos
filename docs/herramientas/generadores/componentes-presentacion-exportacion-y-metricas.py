"""Componentes - Presentación, exportación y métricas (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, paquete, titulo
from componentes import componente, dependencia
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-presentacion-exportacion-y-metricas.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Presentación, exportación y métricas"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"

WC, HC = 180, 60
ANCHO, ALTO = 1020, 600
d = Diagrama("cmp-pres", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

def C(ident): return A.componente(ident)

# Capa Presentación (y=80)
paquete(d, "pkg-pres", "Presentación", 20, 65, 1000, 90, AZUL, AZUL_B)
componente(d, "vblade",   "Vistas Blade",     C("vistas-blade")["detalle"],   50,  90, WC, HC, AZUL, AZUL_B)
componente(d, "g-cmi",    "Gráficas del CMI", C("graficas-cmi")["detalle"],   250, 90, WC, HC, AZUL, AZUL_B)
componente(d, "kanban",   "Tablero Kanban",   C("tablero-kanban")["detalle"],  450, 90, WC, HC, AZUL, AZUL_B)
componente(d, "gantt",    "Diagrama de Gantt",C("diagrama-gantt")["detalle"],  650, 90, WC, HC, GRIS, GRIS_B)  # OOS

# Capa Negocio parcial (y=190)
paquete(d, "pkg-exp", "Negocio (exportación)", 20, 180, 240, 90, VERDE, VERDE_B)
componente(d, "s-exp",   "Svc. exportación", C("svc-exportacion")["detalle"], 50, 205, WC, HC, VERDE, VERDE_B)

# Capa Integración (y=290)
paquete(d, "pkg-int", "Integración", 20, 280, 1000, 90, AMARILLO, AMARILLO_B)
componente(d, "g-pdf",   "Generador PDF",   C("generador-pdf")["detalle"],   50,  305, WC, HC, AMARILLO, AMARILLO_B)
componente(d, "g-xls",   "Generador Excel", C("generador-excel")["detalle"],  250, 305, WC, HC, GRIS,     GRIS_B)  # OOS
componente(d, "exp-met", "Exportador métricas",C("exportador-metricas")["detalle"], 450, 305, WC, HC, AMARILLO, AMARILLO_B)

# Externo (y=400)
paquete(d, "pkg-obs", "Observabilidad", 20, 390, 240, 90, GRIS, GRIS_B)
componente(d, "prom-c", "Prometheus", C("prometheus-c")["detalle"], 50, 415, WC, HC, GRIS, GRIS_B, estereotipo="externo", icono=False)

# Dependencias
dependencia(d, "d-vb-gcmi",  "vblade",  "g-cmi",  "«use»", salida=(0.5, 1), entrada=(0.5, 1))
dependencia(d, "d-vb-kan",   "vblade",  "kanban", "«use»", salida=(0.5, 1), entrada=(0.5, 1))
dependencia(d, "d-vb-gnt",   "vblade",  "gantt",  "«use»", salida=(0.5, 1), entrada=(0.5, 1))
dependencia(d, "d-sexp-gpdf","s-exp",   "g-pdf",  "«use»")
dependencia(d, "d-sexp-gxls","s-exp",   "g-xls",  "«use»")
dependencia(d, "d-prom-emet","prom-c",  "exp-met","métricas HTTP")

d.guardar(SALIDA)
print("Generado", SALIDA)
