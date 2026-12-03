"""Clases - Ejecución, control y cierre (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from arquitectura import RELACION_DIBUJO, cargar
from drawio import LINEA, Diagrama, ancho_pestana, clase, clasificador, hueco_para, lineas_ocupadas, paquete, relacion, titulo
from paleta import AMARILLO, AMARILLO_B, AZUL, MORADO

# ---------------- DATOS ----------------
SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-ejecucion-control-y-cierre.drawio"
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PLAN = next(p for p in A["diagramas"] if p["tipo"] == "clases" and p["nombre"] == "Ejecución, control y cierre")
TITULO, SUBTITULO = f"Clases: {PLAN['nombre']}", "Vista lógica - Diagrama de clases UML"
# Las clases de otro paquete se rellenan con el color de su paquete (el mismo en todos los diagramas)
COLOR_PAQUETE = {"Acceso, portafolio y fases": AZUL, "Inicio y planificación": MORADO}
# ---------------------------------------

W = 230  # ancho de cada clase: cabe «(de Acceso, portafolio y fases)» en el título de las importadas
# Celda (columna, fila, columnas que ocupa). Proyecto es el todo de ocho composiciones y el destino de
# «gestiona»: va en el centro y ocupa cuatro columnas, así cada parte le llega en línea recta (cuatro por
# arriba, cuatro por abajo, Línea base por la izquierda).
CELDA = {
    "registro-horas": (1, 0, 1), "evidencia-conformidad": (3, 0, 1),
    "actividad": (0, 1, 1), "tarea": (1, 1, 1), "usuario": (2, 1, 1), "entregable": (3, 1, 1), "leccion-aprendida": (4, 1, 1),
    "linea-base": (0, 2, 1), "proyecto": (1, 2, 4),
    "solicitud-cambio": (1, 3, 1), "incidente": (2, 3, 1), "corte-valor-ganado": (3, 3, 1), "informe-final": (4, 3, 1),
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
MARGEN = 70  # a los lados: el rodeo de «genera» (44 px fuera de las clases) queda dentro del paquete
X0, Y0 = PKG_X + MARGEN, PKG_Y + 50     # banda libre bajo la pestaña del paquete
columnas = max(c + s for c, _, s in CELDA.values())
filas = max(f for _, f, _ in CELDA.values()) + 1
xs = [X0 + c * (W + HX) for c in range(columnas)]
ys, y = [], Y0
for f in range(filas):
    ys.append(y)
    y += max(alto(i) for i, (_, fi, _) in CELDA.items() if fi == f) + HY
PKG_W = xs[-1] + W + MARGEN - PKG_X
PKG_H = y - HY + 30 - PKG_Y

d = Diagrama("cls-ejecucion", TITULO, PKG_X + PKG_W + 30, PKG_Y + PKG_H + 30)
titulo(d, TITULO, SUBTITULO)
paquete(d, "pkg", PLAN["nombre"], PKG_X, PKG_Y, PKG_W, PKG_H, AMARILLO, AMARILLO_B, ancho_pestana(PLAN["nombre"]))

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
