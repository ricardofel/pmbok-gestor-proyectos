"""Clases - Acceso, portafolio y fases (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from arquitectura import RELACION_DIBUJO, cargar
from drawio import LINEA, Diagrama, ancho_pestana, clase, clasificador, hueco_para, lineas_ocupadas, paquete, relacion, titulo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B

# ---------------- DATOS ----------------
SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-acceso-portafolio-y-fases.drawio"
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PLAN = next(p for p in A["diagramas"] if p["tipo"] == "clases" and p["nombre"] == "Acceso, portafolio y fases")
TITULO, SUBTITULO = f"Clases: {PLAN['nombre']}", "Vista lógica - Diagrama de clases UML"
# ---------------------------------------

W = 200  # ancho de cada clase
# Celda (columna, fila) de cada clase. Usuario y Proyecto en la misma fila, con Membresia encima del hueco
# que los separa: así el triángulo Usuario-Membresia-Proyecto se dibuja sin cruces. AprobacionFase va bajo
# Usuario y en la fila de FaseProyecto: sus dos líneas son rectas y no comparten lado con RegistroAuditoria.
CELDA = {
    "membresia": (2, 0),
    "registro-auditoria": (0, 1), "usuario": (1, 1), "proyecto": (3, 1),
    "dominio-desempeno": (0, 2), "aprobacion-fase": (1, 2), "fase-proyecto": (3, 2),
    "rol": (0, 3), "rol-proyecto": (1, 3), "fase": (2, 3), "entregable-obligatorio": (3, 3),
}
assert set(CELDA) == set(PLAN["incluye"]), "la disposición debe cubrir exactamente las clases del plan"

RELS = [r for r in A["relaciones"] if r["de"] in CELDA and r["a"] in CELDA]
# Separación horizontal: la etiqueta más larga entre columnas vecinas más sitio para las dos multiplicidades
HX = hueco_para(*(r.get("nombre", "") for r in RELS), "0..* 0..*")
HY = 110  # separación vertical: multiplicidades en ambos extremos de las líneas verticales


def alto(ident):
    c = A.clase(ident)
    if c.get("tipo") == "enumeracion":
        return 40 + LINEA * lineas_ocupadas(c["atributos"], W) + 8
    atr, ops = c.get("atributos", []), c.get("operaciones", [])
    alto_a = LINEA * lineas_ocupadas(atr, W) + 8 if atr else 10
    alto_o = LINEA * lineas_ocupadas(ops, W) + 8 if ops else 10
    return 26 + alto_a + 8 + alto_o


PKG_X, PKG_Y = 30, 80
X0, Y0 = PKG_X + 30, PKG_Y + 50          # banda libre bajo la pestaña del paquete
columnas = max(c for c, _ in CELDA.values()) + 1
filas = max(f for _, f in CELDA.values()) + 1
xs = [X0 + c * (W + HX) for c in range(columnas)]
ys, y = [], Y0
for f in range(filas):
    ys.append(y)
    y += max(alto(i) for i, (_, fi) in CELDA.items() if fi == f) + HY
PKG_W = xs[-1] + W + 30 - PKG_X
PKG_H = y - HY + 30 - PKG_Y

d = Diagrama("cls-acceso", TITULO, PKG_X + PKG_W + 30, PKG_Y + PKG_H + 30)
titulo(d, TITULO, SUBTITULO)
paquete(d, "pkg", PLAN["nombre"], PKG_X, PKG_Y, PKG_W, PKG_H, AZUL, AZUL_B, ancho_pestana(PLAN["nombre"]))

for ident, (col, fila) in CELDA.items():
    c = A.clase(ident)
    if c.get("tipo") == "enumeracion":
        clasificador(d, ident, "enumeration", c["nombre"], c["atributos"], xs[col], ys[fila], W, VERDE, VERDE_B)
    else:
        clase(d, ident, c["nombre"], c.get("atributos", []), c.get("operaciones", []), xs[col], ys[fila], W)

for n, r in enumerate(RELS):
    relacion(d, f"r{n}-{r['de']}-{r['a']}", r["de"], r["a"], RELACION_DIBUJO[r.get("tipo", "asociacion")],
             r.get("nombre", ""), r.get("mult_de"), r.get("mult_a"))

d.guardar(SALIDA)
print("Generado", SALIDA)
