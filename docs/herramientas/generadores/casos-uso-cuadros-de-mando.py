"""Casos de uso - Cuadros de mando (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, asociacion, caso, contenido
from drawio import Diagrama, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-cuadros-de-mando.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-30")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W, H = 210, 64
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + 100
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = 280

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

d = Diagrama("uc-cmi", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# SA conecta a todos; GER conecta a CU-30 y CU-32 (columna A)
# SA a la derecha (cerca de CU-31), GER a la izquierda
d.v("gerente",    A.actor("gerente")["nombre"],    PERSONA, 65, 170, 40, 70)
d.v("superadmin", A.actor("superadmin")["nombre"], PERSONA, LIM_X + LIM_W + 60, 170, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

# Columna A: CU-30, CU-32 (gerente + superadmin)
caso(d, "CU-30", "CU-30", A.caso("CU-30")["nombre"], COL_A, 130, "sis")
caso(d, "CU-32", "CU-32", A.caso("CU-32")["nombre"], COL_A, 240, "sis")
# Columna B: CU-31 (solo superadmin)
caso(d, "CU-31", "CU-31", A.caso("CU-31")["nombre"], COL_B, 185, "sis")

asociacion(d, "gerente",    "CU-30", entrada=(0, 0.5))
asociacion(d, "gerente",    "CU-32", entrada=(0, 0.5))
asociacion(d, "superadmin", "CU-30", entrada=(0, 0.3))
asociacion(d, "superadmin", "CU-31", entrada=(1, 0.5))
asociacion(d, "superadmin", "CU-32", entrada=(0, 0.7))

d.guardar(SALIDA)
print("Generado", SALIDA)
