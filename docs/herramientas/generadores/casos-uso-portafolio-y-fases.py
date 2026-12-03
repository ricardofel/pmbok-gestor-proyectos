"""Casos de uso - Portafolio y fases (vista +1 Escenarios)."""
import os, sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, asociacion, caso, contenido, include, paquete_uc
from drawio import Diagrama, ancho_pestana, hueco_para, titulo
from paleta import AZUL, AZUL_B

# ---------------- DATOS ----------------
SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-portafolio-y-fases.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")  # nombres y datos del proyecto
PAQUETE = A.caso("CU-10")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"
# ---------------------------------------

W, H = 210, 64                      # tamaño de cada caso de uso
HX = hueco_para("«include»") + 14   # separación horizontal entre columnas unidas por «include»
COL_A = 270
COL_B = COL_A + W + HX
FILAS = {"CU-07": 170, "CU-08": 300, "CU-09": 400, "CU-39": 500, "CU-10": 600}
Y_FASE = FILAS["CU-10"]
Y_APROBAR = Y_FASE - H - (FILAS["CU-08"] - FILAS["CU-07"] - H)  # mismo hueco vertical que el otro «include»

LIM_X, LIM_Y = 200, 80
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = Y_FASE + H + 50 - LIM_Y
ANCHO, ALTO = LIM_X + LIM_W + 160, LIM_Y + LIM_H + 40

d = Diagrama("uc-portafolio", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# Actores fuera del límite: Superadmin y Gerente a la izquierda, Aprobador a la derecha
d.v("superadmin", A.actor("superadmin")["nombre"], PERSONA, 70, 255, 40, 70)
d.v("gerente", A.actor("gerente")["nombre"], PERSONA, 70, 535, 40, 70)
d.v("aprobador", A.actor("aprobador")["nombre"], PERSONA, LIM_X + LIM_W + 60, Y_APROBAR - 3, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)
paquete_uc(d, "pkg", PAQUETE, LIM_X + 20, LIM_Y + 45, LIM_W - 40, LIM_H - 65, AZUL, AZUL_B,
           ancho_pestana(PAQUETE), "sis")

for codigo, y in FILAS.items():
    caso(d, codigo, codigo, A.caso(codigo)["nombre"], COL_A, y, "pkg", W, H)
caso(d, "CU-11", "CU-11", A.caso("CU-11")["nombre"], COL_B, Y_FASE, "pkg", W, H)
caso(d, "CU-12", "CU-12", A.caso("CU-12")["nombre"], COL_B, Y_APROBAR, "pkg", W, H)

# Asociaciones (actores de la especificación)
for codigo in ("CU-07", "CU-08", "CU-09"):
    asociacion(d, "superadmin", codigo, entrada=(0, 0.5))
for codigo in ("CU-39", "CU-10"):
    asociacion(d, "gerente", codigo, entrada=(0, 0.5))
asociacion(d, "aprobador", "CU-12", entrada=(1, 0.5))

# «include» del caso base al incluido
include(d, "CU-07", "CU-08", (0.5, 1), (0.5, 0))
include(d, "CU-10", "CU-11", (1, 0.5), (0, 0.5))
include(d, "CU-12", "CU-11", (0.5, 1), (0.5, 0))

d.guardar(SALIDA)
print("Generado", SALIDA)
