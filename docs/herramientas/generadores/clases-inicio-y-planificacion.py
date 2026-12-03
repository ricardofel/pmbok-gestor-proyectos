"""Clases - Inicio y planificación (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, clase, clasificador, relacion, paquete, titulo
from paleta import MORADO, MORADO_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-inicio-y-planificacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PKG = "Inicio y planificación"
TITULO_STR = f"Clases: {PKG}"
SUBTITULO = "Vista lógica - Diagrama de clases UML"

WC = 185
WE = 155

ANCHO, ALTO = 1050, 820
d = Diagrama("cls-inicio", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

paquete(d, "pkg", PKG, 20, 68, 1010, 730, MORADO, MORADO_B)

def C(ident):
    return A.clase(ident)

# Fila 1 (y=90): acta-constitucion, interesado, proyecto (referencia)
y1 = 90
clase(d, "acta-constitucion", C("acta-constitucion")["nombre"], C("acta-constitucion")["atributos"], C("acta-constitucion")["operaciones"], 40,  y1, WC)
clase(d, "interesado",        C("interesado")["nombre"],        C("interesado")["atributos"],        [],                                    260, y1, WC)
clase(d, "plan-proyecto",     C("plan-proyecto")["nombre"],     C("plan-proyecto")["atributos"],     [],                                    480, y1, WC)
clase(d, "asignacion-raci",   C("asignacion-raci")["nombre"],   C("asignacion-raci")["atributos"],   [],                                    750, y1, WC)

# Fila 2 (y=320): riesgo, linea-base, elemento-alcance, actividad, partida-presupuesto
y2 = 320
clase(d, "riesgo",            C("riesgo")["nombre"],            C("riesgo")["atributos"],            C("riesgo")["operaciones"],            40,  y2, WC)
clase(d, "linea-base",        C("linea-base")["nombre"],        C("linea-base")["atributos"],        C("linea-base")["operaciones"],        260, y2, WC)
clase(d, "elemento-alcance",  C("elemento-alcance")["nombre"],  C("elemento-alcance")["atributos"],  [],                                    480, y2, WC)
clase(d, "actividad",         C("actividad")["nombre"],         C("actividad")["atributos"],         [],                                    700, y2, WC)
# partida-presupuesto en la misma fila pero debajo de linea-base a la derecha
# Para no solapar, poner en fila 2b
y2b = 490
clase(d, "partida-presupuesto", C("partida-presupuesto")["nombre"], C("partida-presupuesto")["atributos"], [], 260, y2b, WC)

# Fila 3 — enumeraciones (y=600)
y3 = 600
clasificador(d, "enfoque-desarrollo", "enumeracion", C("enfoque-desarrollo")["nombre"], C("enfoque-desarrollo")["atributos"], 40,  y3, WE,  VERDE, VERDE_B)
clasificador(d, "tipo-linea-base",    "enumeracion", C("tipo-linea-base")["nombre"],    C("tipo-linea-base")["atributos"],    220, y3, WE,  VERDE, VERDE_B)

# Relaciones (del JSON — solo los del paquete "Inicio y planificación")
relacion(d, "r-ac-pry", "acta-constitucion",  "plan-proyecto",   "comp", "",       "0..1", "1")
relacion(d, "r-int-pry","interesado",          "plan-proyecto",   "comp", "",       "0..*", "1")
relacion(d, "r-pp-pry", "plan-proyecto",       "asignacion-raci","comp", "",       "0..*", "1")
relacion(d, "r-ris-pry","riesgo",              "linea-base",      "comp", "",       "0..*", "1")
relacion(d, "r-lb-pry", "linea-base",          "elemento-alcance","comp","",       "0..*", "1")
relacion(d, "r-act-lb", "actividad",           "linea-base",      "comp", "",       "0..*", "1")
relacion(d, "r-par-lb", "partida-presupuesto", "linea-base",      "comp", "",       "0..*", "1")

d.guardar(SALIDA)
print("Generado", SALIDA)
