"""Casos de uso - Acceso y administración (vista +1 Escenarios)."""
import os, sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, TITULO_LIMITE, alto_caso, asociacion, caso, contenido, extend, partir
from drawio import Diagrama, ancho_texto, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-acceso-y-administracion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-01")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

# Un solo paquete: sin recuadro de paquete, el nombre va en el título.
# Disposición: Superadmin a la izquierda, a la altura de CU-01, que va solo en la primera fila de la columna B;
# así su línea a CU-01 es horizontal y cruza la columna A por una fila vacía. Sus otros cuatro casos (CU-03..06)
# van en la columna A, debajo, y les llega en abanico por el borde izquierdo. CU-02 va bajo CU-01 («extend»
# vertical) y los otros tres actores, que solo usan CU-01, van a la derecha: ninguna línea cruza la columna B.
W = 210
# Condición del «extend» (arquitectura.json): va a la izquierda de la flecha, en el hueco entre columnas
CONDICION = f"[{A.caso('CU-02')['extiende']['condicion']}]"
# Entre columnas: el abanico de Superadmin no pasa cerca de la columna B y cabe la condición del «extend»
HX = max(120, ancho_texto(CONDICION) + 10 - W / 2 + 30)
HY = 32                   # hueco vertical entre óvalos de una misma columna
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + HX
Y0 = LIM_Y + TITULO_LIMITE + 4   # primera fila de óvalos, por debajo del nombre del sistema
H_ACTOR, BRAZOS = 70, 0.35       # el actor sale a la altura de los brazos (casos_uso.asociacion)


def alto(codigo):
    return alto_caso(1 + len(partir(A.caso(codigo)["nombre"], W)), W)


# Columna B: CU-01 en la fila 0 y CU-02 debajo. Columna A: CU-03..06 desde la fila 1.
Y = {"CU-01": Y0}
Y["CU-02"] = Y["CU-01"] + alto("CU-01") + HY + 20   # sitio para la etiqueta «extend»
y = Y["CU-01"] + alto("CU-01") + HY
for codigo in ("CU-03", "CU-04", "CU-05", "CU-06"):
    Y[codigo] = y
    y += alto(codigo) + HY
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = y - HY + 30 - LIM_Y
X_DER = LIM_X + LIM_W + 60

ANCHO = X_DER + 100
ALTO = LIM_Y + LIM_H + 40

d = Diagrama("uc-acceso", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# Superadmin: los brazos a la altura del centro de CU-01
Y_SA = Y["CU-01"] + alto("CU-01") / 2 - BRAZOS * H_ACTOR
d.v("superadmin", A.actor("superadmin")["nombre"], PERSONA, 65, Y_SA, 40, H_ACTOR)
# Los otros tres actores, a la derecha, repartidos a la altura de CU-01 y CU-02
for i, actor in enumerate(("gerente", "aprobador", "miembro")):
    d.v(actor, A.actor(actor)["nombre"], PERSONA, X_DER, Y["CU-01"] - 20 + i * 110, 40, H_ACTOR)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

caso(d, "CU-01", "CU-01", A.caso("CU-01")["nombre"], COL_B, Y["CU-01"], "sis")
caso(d, "CU-02", "CU-02", A.caso("CU-02")["nombre"], COL_B, Y["CU-02"], "sis")
for codigo in ("CU-03", "CU-04", "CU-05", "CU-06"):
    caso(d, codigo, codigo, A.caso(codigo)["nombre"], COL_A, Y[codigo], "sis")

# Asociaciones
asociacion(d, "superadmin", "CU-01", entrada=(0, 0.5))
for codigo in ("CU-03", "CU-04", "CU-05", "CU-06"):
    asociacion(d, "superadmin", codigo, entrada=(0, 0.5))
asociacion(d, "gerente",   "CU-01", entrada=(1, 0.3))
asociacion(d, "aprobador", "CU-01", entrada=(1, 0.55))
asociacion(d, "miembro",   "CU-01", entrada=(1, 0.8))

# «extend»: CU-02 extiende CU-01 (flecha recta hacia arriba en la columna B), con la condición de
# arquitectura.json a la izquierda de la flecha, en el hueco entre columnas
extend(d, "CU-02", "CU-01", *d.enlace_v("CU-02", "CU-01"))
d.etiqueta("ext-CU-02-CU-01", "cond", CONDICION, 0, -(ancho_texto(CONDICION) / 2 + 10), 0)

d.guardar(SALIDA)
print("Generado", SALIDA)
