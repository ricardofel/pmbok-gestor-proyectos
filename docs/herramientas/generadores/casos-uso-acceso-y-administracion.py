"""Casos de uso - Acceso y administración (vista +1 Escenarios)."""
import os, sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, TITULO_LIMITE, asociacion, caso, contenido, extend
from drawio import Diagrama, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-acceso-y-administracion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-01")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

# Single paquete -> sin recuadro de paquete, nombre en el título
W, H = 210, 64
LIM_X, LIM_Y = 200, 80
COL_A, COL_B = LIM_X + 30, LIM_X + 30 + W + 100
LIM_W = COL_B + W + 40 - LIM_X
Y0 = LIM_Y + TITULO_LIMITE + 4   # primera fila de óvalos, por debajo del nombre del sistema
PASO = 96                         # de una fila de la columna B a la siguiente
LIM_H = Y0 + 4 * PASO + 30 - LIM_Y

ANCHO = LIM_X + LIM_W + 80
ALTO = max(LIM_Y + LIM_H + 40, 540)

d = Diagrama("uc-acceso", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# Actores (izquierda, x=65): SA, GER, APR, MIE — todos conectan a CU-01
d.v("superadmin", A.actor("superadmin")["nombre"], PERSONA, 65, 108, 40, 70)
d.v("gerente",    A.actor("gerente")["nombre"],    PERSONA, 65, 220, 40, 70)
d.v("aprobador",  A.actor("aprobador")["nombre"],  PERSONA, 65, 320, 40, 70)
d.v("miembro",    A.actor("miembro")["nombre"],    PERSONA, 65, 420, 40, 70)

# Límite del sistema (sin paquete)
contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

# Columna A: CU-01 y CU-02
caso(d, "CU-01", "CU-01", A.caso("CU-01")["nombre"], COL_A, 148, "sis")
caso(d, "CU-02", "CU-02", A.caso("CU-02")["nombre"], COL_A, 262, "sis")

# Columna B: CU-03..06
caso(d, "CU-03", "CU-03", A.caso("CU-03")["nombre"], COL_B, Y0, "sis")
caso(d, "CU-04", "CU-04", A.caso("CU-04")["nombre"], COL_B, Y0 + PASO, "sis")
caso(d, "CU-05", "CU-05", A.caso("CU-05")["nombre"], COL_B, Y0 + 2 * PASO, "sis")
caso(d, "CU-06", "CU-06", A.caso("CU-06")["nombre"], COL_B, Y0 + 3 * PASO, "sis")

# Asociaciones — 4 actores a CU-01 (distribuidos en la parte izquierda del óvalo)
asociacion(d, "superadmin", "CU-01", entrada=(0, 0.2))
asociacion(d, "gerente",    "CU-01", entrada=(0, 0.45))
asociacion(d, "aprobador",  "CU-01", entrada=(0, 0.65))
asociacion(d, "miembro",    "CU-01", entrada=(0, 0.85))
# Superadmin también usa CU-03..06
asociacion(d, "superadmin", "CU-03", entrada=(0, 0.5))
asociacion(d, "superadmin", "CU-04", entrada=(0, 0.5))
asociacion(d, "superadmin", "CU-05", entrada=(0, 0.5))
asociacion(d, "superadmin", "CU-06", entrada=(0, 0.5))

# «extend»: CU-02 extiende CU-01 (flecha hacia arriba dentro de la misma columna)
extend(d, "CU-02", "CU-01", (0.5, 0), (0.5, 1))

d.guardar(SALIDA)
print("Generado", SALIDA)
