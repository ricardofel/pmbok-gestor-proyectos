"""Clases - Ejecución, control y cierre (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, clase, relacion, paquete, titulo
from paleta import AMARILLO, AMARILLO_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-ejecucion-control-y-cierre.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PKG = "Ejecución, control y cierre"
TITULO_STR = f"Clases: {PKG}"
SUBTITULO = "Vista lógica - Diagrama de clases UML"

WC = 195

ANCHO, ALTO = 1020, 740
d = Diagrama("cls-ejecucion", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

paquete(d, "pkg", PKG, 20, 68, 980, 650, AMARILLO, AMARILLO_B)

def C(ident):
    return A.clase(ident)

# Fila 1 (y=90): tarea, registro-horas, incidente
y1 = 90
clase(d, "tarea",           C("tarea")["nombre"],          C("tarea")["atributos"],          C("tarea")["operaciones"],           40,  y1, WC)
clase(d, "registro-horas",  C("registro-horas")["nombre"], C("registro-horas")["atributos"], [],                                   270, y1, WC)
clase(d, "incidente",       C("incidente")["nombre"],      C("incidente")["atributos"],       C("incidente")["operaciones"],        500, y1, WC)

# Fila 2 (y=290): entregable, evidencia-conformidad, solicitud-cambio
y2 = 290
clase(d, "entregable",          C("entregable")["nombre"],          C("entregable")["atributos"],          C("entregable")["operaciones"],    40,  y2, WC)
clase(d, "evidencia-conformidad",C("evidencia-conformidad")["nombre"],C("evidencia-conformidad")["atributos"],[],                              270, y2, WC)
clase(d, "solicitud-cambio",    C("solicitud-cambio")["nombre"],    C("solicitud-cambio")["atributos"],    C("solicitud-cambio")["operaciones"], 500, y2, WC)

# Fila 3 (y=490): corte-valor-ganado, leccion-aprendida, informe-final
y3 = 490
clase(d, "corte-valor-ganado", C("corte-valor-ganado")["nombre"], C("corte-valor-ganado")["atributos"], C("corte-valor-ganado")["operaciones"], 40,  y3, WC)
clase(d, "leccion-aprendida",  C("leccion-aprendida")["nombre"],  C("leccion-aprendida")["atributos"],  [],                                     270, y3, WC)
clase(d, "informe-final",      C("informe-final")["nombre"],      C("informe-final")["atributos"],      [],                                     500, y3, WC)

# Relaciones (del JSON — paquete "Ejecución, control y cierre")
relacion(d, "r-tar-pry",  "tarea",              "solicitud-cambio",    "comp",  "",           "0..*", "1")
relacion(d, "r-rh-tar",   "registro-horas",      "tarea",              "comp",  "",           "0..*", "1")
relacion(d, "r-inc-pry",  "incidente",           "solicitud-cambio",   "comp",  "",           "0..*", "1")
relacion(d, "r-ent-pry",  "entregable",          "solicitud-cambio",   "comp",  "",           "0..*", "1")
relacion(d, "r-ev-ent",   "evidencia-conformidad","entregable",        "comp",  "",           "0..*", "1")
relacion(d, "r-sc-lb",    "solicitud-cambio",    "leccion-aprendida",  "asoc",  "genera",     "0..1", "0..1")
relacion(d, "r-cvg-pry",  "corte-valor-ganado",  "informe-final",      "comp",  "",           "0..*", "1")
relacion(d, "r-la-pry",   "leccion-aprendida",   "informe-final",      "comp",  "",           "0..*", "1")

d.guardar(SALIDA)
print("Generado", SALIDA)
