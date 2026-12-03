"""Casos de uso - Calidad y operación (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import LIMITE, PERSONA, TITULO_LIMITE, alto_caso, asociacion, caso, contenido, include, partir
from drawio import Diagrama, hueco_para, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-calidad-y-operacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-33")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W = 210
HX = hueco_para("«include»") + 14
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + HX
Y0 = LIM_Y + TITULO_LIMITE + 4   # primera fila de óvalos, por debajo del nombre del sistema
PASO = 96                         # de una fila de la columna B a la siguiente
FUERA = "fuera de los 3 días"


def alto(codigo, nota=""):
    return alto_caso(1 + len(partir(A.caso(codigo)["nombre"], W)) + (1 if nota else 0), W)


# Columna B: los tres casos que incluye CU-33. Columna A: CU-33 a la altura del central (su «include» es recto)
# y debajo los dos casos fuera de alcance.
Y_B = {"CU-34": Y0, "CU-35": Y0 + PASO, "CU-36": Y0 + 2 * PASO}
Y_33 = Y_B["CU-35"] + (alto("CU-35") - alto("CU-33")) / 2
Y_37 = Y_B["CU-36"] + alto("CU-36") + 40
Y_38 = Y_37 + alto("CU-37", FUERA) + 40
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = Y_38 + alto("CU-38", FUERA) + 30 - LIM_Y

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

d = Diagrama("uc-calidad", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# Actores izquierda
d.v("desarrollador",  A.actor("desarrollador")["nombre"],  PERSONA, 65, Y_33 - 40, 40, 70)
d.v("github-actions", A.actor("github-actions")["nombre"], PERSONA, 65, Y_37 - 10, 40, 70)
# Actores derecha
RIGHT_X = LIM_X + LIM_W + 60
d.v("sonarqube",    A.actor("sonarqube")["nombre"],    PERSONA, RIGHT_X, Y_B["CU-34"] - 3, 40, 70)
d.v("prometheus",   A.actor("prometheus")["nombre"],   PERSONA, RIGHT_X, Y_B["CU-35"] + 20, 40, 70)
d.v("grafana",      A.actor("grafana")["nombre"],      PERSONA, RIGHT_X, Y_B["CU-36"] + 20, 40, 70)
d.v("alertmanager", A.actor("alertmanager")["nombre"], PERSONA, RIGHT_X, Y_38, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

caso(d, "CU-33", "CU-33", A.caso("CU-33")["nombre"], COL_A, Y_33, "sis")
# CU-37 y CU-38 fuera del alcance de los 3 días
caso(d, "CU-37", "CU-37", A.caso("CU-37")["nombre"], COL_A, Y_37, "sis", fuera_de_alcance=True, nota=FUERA)
caso(d, "CU-38", "CU-38", A.caso("CU-38")["nombre"], COL_A, Y_38, "sis", fuera_de_alcance=True, nota=FUERA)
for codigo, y in Y_B.items():
    caso(d, codigo, codigo, A.caso(codigo)["nombre"], COL_B, y, "sis")

# Asociaciones
asociacion(d, "desarrollador",  "CU-33", entrada=(0, 0.4))
asociacion(d, "github-actions", "CU-33", entrada=(0, 0.6))
asociacion(d, "github-actions", "CU-36", entrada=(0, 0.5))
asociacion(d, "github-actions", "CU-37", entrada=(0, 0.5))
asociacion(d, "sonarqube",    "CU-34", entrada=(1, 0.5))
asociacion(d, "prometheus",   "CU-35", entrada=(1, 0.4))
asociacion(d, "grafana",      "CU-35", entrada=(1, 0.6))
asociacion(d, "prometheus",   "CU-38", entrada=(1, 0.4))
asociacion(d, "alertmanager", "CU-38", entrada=(1, 0.6))

# CU-33 «include» CU-34, CU-35, CU-36: el central, recto con d.enlace_h; los otros dos, en diagonal desde el borde
include(d, "CU-33", "CU-34", (1, 0.25), (0, 0.5))
include(d, "CU-33", "CU-35", *d.enlace_h("CU-33", "CU-35"))
include(d, "CU-33", "CU-36", (1, 0.75), (0, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
