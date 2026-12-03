"""Casos de uso - Seguimiento, control y cierre (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, asociacion, caso, contenido, include
from drawio import Diagrama, hueco_para, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-seguimiento-control-y-cierre.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-24")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W, H = 210, 64
HX = hueco_para("«include»") + 14   # separación entre columnas con «include»
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + HX
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = 490

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

d = Diagrama("uc-seguimiento", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

d.v("gerente",   A.actor("gerente")["nombre"],   PERSONA, 65, 280, 40, 70)
d.v("aprobador", A.actor("aprobador")["nombre"], PERSONA, LIM_X + LIM_W + 60, 158, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

# Columna A (gerente): CU-24, CU-25, CU-27, CU-28
caso(d, "CU-24", "CU-24", A.caso("CU-24")["nombre"], COL_A, 110, "sis")
caso(d, "CU-25", "CU-25", A.caso("CU-25")["nombre"], COL_A, 206, "sis")
caso(d, "CU-27", "CU-27", A.caso("CU-27")["nombre"], COL_A, 302, "sis")
caso(d, "CU-28", "CU-28", A.caso("CU-28")["nombre"], COL_A, 398, "sis")
# Columna B: CU-26 (aprobador) y CU-29 (sin actores, incluido)
caso(d, "CU-26", "CU-26", A.caso("CU-26")["nombre"], COL_B, 158, "sis")
caso(d, "CU-29", "CU-29", A.caso("CU-29")["nombre"], COL_B, 398, "sis")

asociacion(d, "gerente",   "CU-24", entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-25", entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-27", entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-28", entrada=(0, 0.5))
asociacion(d, "aprobador", "CU-26", entrada=(1, 0.5))

# CU-28 →include→ CU-29 (misma fila, flecha horizontal)
include(d, "CU-28", "CU-29", (1, 0.5), (0, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
