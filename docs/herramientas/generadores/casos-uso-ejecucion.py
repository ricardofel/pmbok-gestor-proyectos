"""Casos de uso - Ejecución (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, asociacion, caso, contenido
from drawio import Diagrama, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-ejecucion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-19")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W, H = 210, 64
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + 100
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = 490

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

d = Diagrama("uc-ejecucion", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

d.v("gerente", A.actor("gerente")["nombre"], PERSONA, 65, 280, 40, 70)
d.v("miembro", A.actor("miembro")["nombre"], PERSONA, LIM_X + LIM_W + 60, 128, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

# Columna A (gerente): CU-19, CU-20, CU-21, CU-22
caso(d, "CU-19", "CU-19", A.caso("CU-19")["nombre"], COL_A, 110, "sis")
caso(d, "CU-20", "CU-20", A.caso("CU-20")["nombre"], COL_A, 206, "sis")
caso(d, "CU-21", "CU-21", A.caso("CU-21")["nombre"], COL_A, 302, "sis")
caso(d, "CU-22", "CU-22", A.caso("CU-22")["nombre"], COL_A, 398, "sis")
# Columna B: CU-40 (miembro) y CU-23 (gerente)
caso(d, "CU-40", "CU-40", A.caso("CU-40")["nombre"], COL_B, 110, "sis")
caso(d, "CU-23", "CU-23", A.caso("CU-23")["nombre"], COL_B, 398, "sis")

asociacion(d, "gerente", "CU-19", entrada=(0, 0.5))
asociacion(d, "gerente", "CU-20", entrada=(0, 0.5))
asociacion(d, "gerente", "CU-21", entrada=(0, 0.5))
asociacion(d, "gerente", "CU-22", entrada=(0, 0.5))
asociacion(d, "gerente", "CU-23", entrada=(0, 0.5))
asociacion(d, "miembro", "CU-40", entrada=(1, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
