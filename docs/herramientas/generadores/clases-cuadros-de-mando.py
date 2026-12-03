"""Clases - Cuadros de mando (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, clase, clasificador, relacion, paquete, titulo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-cuadros-de-mando.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PKG = "Cuadros de mando"
TITULO_STR = f"Clases: {PKG}"
SUBTITULO = "Vista lógica - Diagrama de clases UML"

WC = 195
WE = 165

ANCHO, ALTO = 740, 480
d = Diagrama("cls-cmi", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

paquete(d, "pkg", PKG, 20, 68, 700, 390, AZUL, AZUL_B)

def C(ident):
    return A.clase(ident)

# Fila 1 (y=90): indicador, medicion-indicador
y1 = 90
clase(d, "indicador",         C("indicador")["nombre"],         C("indicador")["atributos"],         C("indicador")["operaciones"], 40,  y1, WC)
clase(d, "medicion-indicador",C("medicion-indicador")["nombre"],C("medicion-indicador")["atributos"],[],                             270, y1, WC)

# Fila 2 — enumeraciones (y=280)
y2 = 280
clasificador(d, "perspectiva", "enumeracion", C("perspectiva")["nombre"], C("perspectiva")["atributos"], 40,  y2, WE,  VERDE, VERDE_B)
clasificador(d, "semaforo",    "enumeracion", C("semaforo")["nombre"],    C("semaforo")["atributos"],    220, y2, 155, VERDE, VERDE_B)

# Relaciones (del JSON)
relacion(d, "r-med-ind", "medicion-indicador", "indicador", "comp",  "",  "0..*", "1")

d.guardar(SALIDA)
print("Generado", SALIDA)
