"""Clases - Acceso, portafolio y fases (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, clase, clasificador, relacion, paquete, titulo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "clases-acceso-portafolio-y-fases.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PKG = "Acceso, portafolio y fases"
TITULO_STR = f"Clases: {PKG}"
SUBTITULO = "Vista lógica - Diagrama de clases UML"

WC = 190   # ancho clase
WE = 165   # ancho enum

ANCHO, ALTO = 1020, 860
d = Diagrama("cls-acceso", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

paquete(d, "pkg", PKG, 20, 68, 980, 710, AZUL, AZUL_B)

def C(ident):
    return A.clase(ident)

# Fila 1 (y=90): usuario, proyecto, membresia
y1 = 90
clase(d, "usuario",   C("usuario")["nombre"],   C("usuario")["atributos"],   C("usuario")["operaciones"],    40,  y1, WC)
clase(d, "proyecto",  C("proyecto")["nombre"],  C("proyecto")["atributos"],  C("proyecto")["operaciones"],   260, y1, WC)
clase(d, "membresia", C("membresia")["nombre"], C("membresia")["atributos"], [],                             490, y1, WC)

# Fila 2 (y=310): fase-proyecto, aprobacion-fase, registro-auditoria, entregable-obligatorio
y2 = 310
clase(d, "fase-proyecto",          C("fase-proyecto")["nombre"],          C("fase-proyecto")["atributos"],          C("fase-proyecto")["operaciones"],    40,  y2, WC)
clase(d, "aprobacion-fase",        C("aprobacion-fase")["nombre"],        C("aprobacion-fase")["atributos"],        [],                                    260, y2, WC)
clase(d, "registro-auditoria",     C("registro-auditoria")["nombre"],     C("registro-auditoria")["atributos"],     [],                                    480, y2, WC)
clase(d, "entregable-obligatorio", C("entregable-obligatorio")["nombre"], C("entregable-obligatorio")["atributos"], C("entregable-obligatorio")["operaciones"], 40, 480, WC)

# Fila 3 — enumeraciones (y=640, desplazada para dar espacio a entregable-obligatorio)
y3 = 640
clasificador(d, "rol",              "enumeracion", C("rol")["nombre"],             C("rol")["atributos"],              40,  y3, WE,  VERDE, VERDE_B)
clasificador(d, "rol-proyecto",     "enumeracion", C("rol-proyecto")["nombre"],    C("rol-proyecto")["atributos"],     220, y3, WE,  VERDE, VERDE_B)
clasificador(d, "fase",             "enumeracion", C("fase")["nombre"],            C("fase")["atributos"],             400, y3, WE,  VERDE, VERDE_B)
clasificador(d, "dominio-desempeno","enumeracion", C("dominio-desempeno")["nombre"],C("dominio-desempeno")["atributos"],580, y3, 180, VERDE, VERDE_B)

# Relaciones
relacion(d, "r-usr-pry", "usuario",              "proyecto",         "asoc", "gestiona",    "1",    "0..*")
relacion(d, "r-mem-usr", "membresia",             "usuario",          "asoc", "",            "0..*", "1")
relacion(d, "r-mem-pry", "membresia",             "proyecto",         "asoc", "",            "0..*", "1")
relacion(d, "r-fp-pry",  "fase-proyecto",         "proyecto",         "comp", "",            "5",    "1")
relacion(d, "r-eo-fp",   "entregable-obligatorio","fase-proyecto",    "comp", "",            "0..*", "1",   salida=(0.5, 0), entrada=(0.5, 1))
relacion(d, "r-af-fp",   "aprobacion-fase",       "fase-proyecto",    "comp", "",            ("0..*", 20, -16), "1")
relacion(d, "r-af-usr",  "aprobacion-fase",       "usuario",          "asoc", "aprobada por","0..*", "1")
relacion(d, "r-ra-usr",  "registro-auditoria",    "usuario",          "asoc", "realizada por","0..*","1")

d.guardar(SALIDA)
print("Generado", SALIDA)
