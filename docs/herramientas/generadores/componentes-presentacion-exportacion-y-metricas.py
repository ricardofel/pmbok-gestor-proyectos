"""Componentes - Presentación, exportación y métricas (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ancho_pestana, hueco_para, paquete, titulo
from componentes import componente, dependencia
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-presentacion-exportacion-y-metricas.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Presentación, exportación y métricas"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"

WC, HC = 180, 60
# Separación entre columnas: cabe la etiqueta más larga de las dependencias
HX = hueco_para("«use»", "métricas HTTP")
HY = 80              # entre filas de un mismo paquete: cabe «use» en el tramo vertical
PKG_X, PKG_Y = 20, 70
ARRIBA, ABAJO, ENTRE = 40, 20, 30   # banda de la pestaña, margen inferior y hueco entre paquetes
# La primera columna empieza a la derecha de la pestaña más ancha que reciba líneas desde arriba (Integración)
X0 = PKG_X + 40
assert X0 + WC / 2 > PKG_X + ancho_pestana("Integración") + 10
xs = [X0 + c * (WC + HX) for c in range(3)]
PKG_W = xs[-1] + WC + 40 - PKG_X

# Paquetes de arriba abajo, cada uno con sus filas de componentes: (ident, nombre, relleno, borde, filas)
# Vistas Blade va encima de Tablero Kanban y usa los tres componentes de la fila de abajo: una línea recta y
# dos codos, sin compartir puerto. Svc. exportación va encima de Generador PDF y Prometheus debajo del
# Exportador de métricas.
PAQUETES = [
    ("pkg-pres", "Presentación", AZUL, AZUL_B, [[None, "vblade", None], ["g-cmi", "kanban", "gantt"]]),
    ("pkg-exp", "Negocio (exportación)", VERDE, VERDE_B, [["s-exp", None, None]]),
    ("pkg-int", "Integración", AMARILLO, AMARILLO_B, [["g-pdf", "g-xls", "exp-met"]]),
    ("pkg-obs", "Observabilidad", GRIS, GRIS_B, [[None, None, "prom-c"]]),
]
POS, CAJAS, y = {}, [], PKG_Y
for ident, nombre, relleno, borde, filas in PAQUETES:
    y_fila = y + ARRIBA
    for fila in filas:
        for col, comp in enumerate(fila):
            if comp:
                POS[comp] = (xs[col], y_fila)
        y_fila += HC + HY
    alto = ARRIBA + len(filas) * HC + (len(filas) - 1) * HY + ABAJO
    CAJAS.append((ident, nombre, relleno, borde, y, alto))
    y += alto + ENTRE

d = Diagrama("cmp-pres", TITULO_STR, PKG_X + PKG_W + 20, y - ENTRE + 20)
titulo(d, TITULO_STR, SUBTITULO)
for ident, nombre, relleno, borde, y_pkg, alto in CAJAS:
    paquete(d, ident, nombre, PKG_X, y_pkg, PKG_W, alto, relleno, borde)


def C(ident): return A.componente(ident)


# (ident del dibujo, nombre, id en arquitectura.json, relleno, borde, extra). Gris = fuera de los 3 días.
COMPONENTES = [
    ("vblade", "Vistas Blade", "vistas-blade", AZUL, AZUL_B, {}),
    ("g-cmi", "Gráficas del CMI", "graficas-cmi", AZUL, AZUL_B, {}),
    ("kanban", "Tablero Kanban", "tablero-kanban", AZUL, AZUL_B, {}),
    ("gantt", "Diagrama de Gantt", "diagrama-gantt", GRIS, GRIS_B, {}),
    ("s-exp", "Svc. exportación", "svc-exportacion", VERDE, VERDE_B, {}),
    ("g-pdf", "Generador PDF", "generador-pdf", AMARILLO, AMARILLO_B, {}),
    ("g-xls", "Generador Excel", "generador-excel", GRIS, GRIS_B, {}),
    ("exp-met", "Exportador métricas", "exportador-metricas", AMARILLO, AMARILLO_B, {}),
    ("prom-c", "Prometheus", "prometheus-c", GRIS, GRIS_B, {"estereotipo": "externo", "icono": False}),
]
for ident, nombre, id_json, relleno, borde, extra in COMPONENTES:
    componente(d, ident, nombre, C(id_json)["detalle"], *POS[ident], WC, HC, relleno, borde, **extra)

# Dependencias: auto=True, la ruta la calcula enlace_auto
dependencia(d, "d-vb-kan",   "vblade",  "kanban", "«use»", auto=True)
dependencia(d, "d-vb-gcmi",  "vblade",  "g-cmi",  "«use»", auto=True)
dependencia(d, "d-vb-gnt",   "vblade",  "gantt",  "«use»", auto=True)
dependencia(d, "d-sexp-gpdf","s-exp",   "g-pdf",  "«use»", auto=True)
dependencia(d, "d-sexp-gxls","s-exp",   "g-xls",  "«use»", auto=True)
dependencia(d, "d-prom-emet","prom-c",  "exp-met","métricas HTTP", auto=True)

d.guardar(SALIDA)
print("Generado", SALIDA)
