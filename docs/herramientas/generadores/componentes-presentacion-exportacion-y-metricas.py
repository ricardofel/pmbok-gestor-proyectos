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

PLAN = next(p for p in A["diagramas"] if p["tipo"] == "componentes" and p["nombre"] == "Presentación, exportación y métricas")

# Paquetes de arriba abajo, cada uno con sus filas de componentes (ids de arquitectura.json):
# (ident, nombre, relleno, borde, filas). Vistas Blade va debajo de Tablero Kanban y encima de Controladores:
# Controladores le llega en recta desde abajo y él usa la fila de arriba (una recta y dos codos). Debajo de
# Controladores, el Servicio de exportación (recta) con el de indicadores a su derecha; debajo, los generadores
# y, bajo el Exportador de métricas, Prometheus.
PAQUETES = [
    ("pkg-pres", "Presentación", AZUL, AZUL_B,
     [["graficas-cmi", "tablero-kanban", "diagrama-gantt"], [None, "vistas-blade", None]]),
    ("pkg-http", "HTTP (Núcleo)", GRIS, GRIS_B, [[None, "controladores", None]]),
    ("pkg-neg", "Negocio", VERDE, VERDE_B, [[None, "svc-exportacion", "svc-indicadores"]]),
    ("pkg-int", "Integración", AMARILLO, AMARILLO_B, [["generador-pdf", "generador-excel", "exportador-metricas"]]),
    ("pkg-obs", "Observabilidad", GRIS, GRIS_B, [[None, None, "prometheus-c"]]),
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
assert set(POS) == set(PLAN["incluye"]), "la disposición debe cubrir exactamente los componentes del plan"

d = Diagrama("cmp-pres", TITULO_STR, PKG_X + PKG_W + 20, y - ENTRE + 20)
titulo(d, TITULO_STR, SUBTITULO)
for ident, nombre, relleno, borde, y_pkg, alto in CAJAS:
    paquete(d, ident, nombre, PKG_X, y_pkg, PKG_W, alto, relleno, borde)


def C(ident): return A.componente(ident)


# Relleno de cada componente. Gris = fuera de los 3 días, externo o referencia a la vista del núcleo.
REFERENCIAS = {"controladores", "svc-indicadores"}   # se dibujan aquí, pero viven en la vista del núcleo
COLOR = {"vistas-blade": (AZUL, AZUL_B), "graficas-cmi": (AZUL, AZUL_B), "tablero-kanban": (AZUL, AZUL_B),
         "svc-exportacion": (VERDE, VERDE_B), "generador-pdf": (AMARILLO, AMARILLO_B),
         "exportador-metricas": (AMARILLO, AMARILLO_B)}
for ident, (x, y_c) in POS.items():
    c = C(ident)
    relleno, borde = COLOR.get(ident, (GRIS, GRIS_B))
    extra = {"estereotipo": "externo", "icono": False} if c["tipo"] == "externo" else {}
    detalle = c["detalle"] + (" · ver vista núcleo" if ident in REFERENCIAS else "")
    componente(d, ident, c["nombre"], detalle, x, y_c, WC, HC, relleno, borde, **extra)

# Dependencias de arquitectura.json entre los componentes del plan; la ruta la calcula enlace_auto
for dep in A["dependencias"]:
    if dep["de"] in POS and dep["a"] in POS:
        dependencia(d, f"d-{dep['de']}-{dep['a']}", dep["de"], dep["a"], dep.get("interfaz", "«use»"), auto=True)

d.guardar(SALIDA)
print("Generado", SALIDA)
