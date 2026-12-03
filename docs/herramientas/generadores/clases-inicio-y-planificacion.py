"""Clases - Inicio y planificación (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from arquitectura import RELACION_DIBUJO, cargar
from drawio import LINEA, Diagrama, ancho_pestana, clase, clasificador, hueco_para, lineas_ocupadas, paquete, relacion, titulo
from paleta import AZUL, MORADO, MORADO_B, VERDE, VERDE_B

# ---------------- DATOS ----------------
SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-inicio-y-planificacion.drawio"
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PLAN = next(p for p in A["diagramas"] if p["tipo"] == "clases" and p["nombre"] == "Inicio y planificación")
TITULO, SUBTITULO = f"Clases: {PLAN['nombre']}", "Vista lógica - Diagrama de clases UML"
# Las clases de otro paquete se rellenan con el color de su paquete (el mismo en todos los diagramas)
COLOR_PAQUETE = {"Acceso, portafolio y fases": AZUL}
# ---------------------------------------

W = 230  # ancho de cada clase: cabe «(de Acceso, portafolio y fases)» en el título de las importadas
# Celda (columna, fila, columnas que ocupa). Proyecto, el todo de cinco composiciones, va en el centro y
# ocupa dos columnas: así cada parte le llega en línea recta (dos por arriba, una por cada lado, una por abajo).
CELDA = {
    "enfoque-desarrollo": (0, 0, 1), "interesado": (1, 0, 1), "plan-proyecto": (2, 0, 1), "asignacion-raci": (3, 0, 1),
    "acta-constitucion": (0, 1, 1), "proyecto": (1, 1, 2), "riesgo": (3, 1, 1),
    "elemento-alcance": (1, 2, 1), "linea-base": (2, 2, 1), "partida-presupuesto": (3, 2, 1),
    "actividad": (2, 3, 1), "tipo-linea-base": (3, 3, 1),
}
assert set(CELDA) == set(PLAN["incluye"]), "la disposición debe cubrir exactamente las clases del plan"

RELS = [r for r in A["relaciones"] if r["de"] in CELDA and r["a"] in CELDA]
# Separación horizontal: la etiqueta más larga entre columnas vecinas más sitio para las dos multiplicidades
HX = hueco_para(*(r.get("nombre", "") for r in RELS), "0..* 0..*")
HY = 110  # separación vertical: multiplicidades en ambos extremos de las líneas verticales


def ancho(ident):
    span = CELDA[ident][2]
    return span * W + (span - 1) * HX


def nota_paquete(c):
    return None if c["paquete"] == PLAN["nombre"] else f"(de {c['paquete']})"


def alto(ident):
    c, w = A.clase(ident), ancho(ident)
    if c.get("tipo") == "enumeracion":
        return 40 + LINEA * lineas_ocupadas(c["atributos"], w) + 8
    atr, ops = c.get("atributos", []), c.get("operaciones", [])
    alto_a = LINEA * lineas_ocupadas(atr, w) + 8 if atr else 10
    alto_o = LINEA * lineas_ocupadas(ops, w) + 8 if ops else 10
    return (40 if nota_paquete(c) else 26) + alto_a + 8 + alto_o


PKG_X, PKG_Y = 30, 80
X0, Y0 = PKG_X + 30, PKG_Y + 50          # banda libre bajo la pestaña del paquete
columnas = max(c + s for c, _, s in CELDA.values())
filas = max(f for _, f, _ in CELDA.values()) + 1
xs = [X0 + c * (W + HX) for c in range(columnas)]
ys, y = [], Y0
for f in range(filas):
    ys.append(y)
    y += max(alto(i) for i, (_, fi, _) in CELDA.items() if fi == f) + HY
PKG_W = xs[-1] + W + 30 - PKG_X
PKG_H = y - HY + 30 - PKG_Y

d = Diagrama("cls-inicio", TITULO, PKG_X + PKG_W + 30, PKG_Y + PKG_H + 30)
titulo(d, TITULO, SUBTITULO)
paquete(d, "pkg", PLAN["nombre"], PKG_X, PKG_Y, PKG_W, PKG_H, MORADO, MORADO_B, ancho_pestana(PLAN["nombre"]))

for ident, (col, fila, _) in CELDA.items():
    c = A.clase(ident)
    if c.get("tipo") == "enumeracion":
        clasificador(d, ident, "enumeration", c["nombre"], c["atributos"], xs[col], ys[fila], ancho(ident), VERDE, VERDE_B)
    else:
        nota = nota_paquete(c)
        relleno = COLOR_PAQUETE[c["paquete"]] if nota else "#ffffff"
        clase(d, ident, c["nombre"], c.get("atributos", []), c.get("operaciones", []), xs[col], ys[fila], ancho(ident),
              relleno=relleno, restriccion=nota)

for n, r in enumerate(RELS):
    relacion(d, f"r{n}-{r['de']}-{r['a']}", r["de"], r["a"], RELACION_DIBUJO[r.get("tipo", "asociacion")],
             r.get("nombre", ""), r.get("mult_de"), r.get("mult_a"))

d.guardar(SALIDA)
print("Generado", SALIDA)
