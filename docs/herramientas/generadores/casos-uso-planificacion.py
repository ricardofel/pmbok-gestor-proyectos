"""Casos de uso - Planificación (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, asociacion, caso, contenido
from drawio import Diagrama, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-planificacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-16")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W, H = 210, 64
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + 100
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = 380

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

d = Diagrama("uc-planificacion", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

d.v("gerente",   A.actor("gerente")["nombre"],   PERSONA, 65, 220, 40, 70)
d.v("aprobador", A.actor("aprobador")["nombre"], PERSONA, LIM_X + LIM_W + 60, 220, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

caso(d, "CU-16", "CU-16", A.caso("CU-16")["nombre"], COL_A, 110, "sis")
caso(d, "CU-17", "CU-17", A.caso("CU-17")["nombre"], COL_A, 200, "sis")
caso(d, "CU-41", "CU-41", A.caso("CU-41")["nombre"], COL_A, 290, "sis")
caso(d, "CU-18", "CU-18", A.caso("CU-18")["nombre"], COL_B, 200, "sis")

asociacion(d, "gerente",   "CU-16", entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-17", entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-41", entrada=(0, 0.5))
asociacion(d, "aprobador", "CU-18", entrada=(1, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
