"""Casos de uso - Calidad y operación (vista +1 Escenarios)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from casos_uso import CASO, LIMITE, PERSONA, asociacion, caso, contenido, include
from drawio import Diagrama, hueco_para, titulo

SALIDA = Path(__file__).resolve().parents[2] / "05-escenarios" / "casos-uso-calidad-y-operacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PAQUETE = A.caso("CU-33")["paquete"]
TITULO, SUBTITULO = f"Casos de uso: {PAQUETE}", "Escenarios (+1) - Diagrama de casos de uso UML"

W, H = 210, 64
H_OOS = 80   # alto extra para los casos fuera de los 3 días
HX = hueco_para("«include»") + 14
LIM_X, LIM_Y = 200, 80
COL_A = LIM_X + 30
COL_B = COL_A + W + HX
LIM_W = COL_B + W + 40 - LIM_X
LIM_H = 530

ANCHO = LIM_X + LIM_W + 100
ALTO = LIM_Y + LIM_H + 60

# Estilo "fuera de los 3 días": gris
CASO_OOS = CASO.replace("fillColor=#ffffff", "fillColor=#f5f5f5").replace(
    "strokeColor=#000000", "strokeColor=#666666")

d = Diagrama("uc-calidad", TITULO, ANCHO, ALTO)
titulo(d, TITULO, SUBTITULO)

# Actores izquierda
d.v("desarrollador",  A.actor("desarrollador")["nombre"],  PERSONA, 65, 170, 40, 70)
d.v("github-actions", A.actor("github-actions")["nombre"], PERSONA, 65, 400, 40, 70)
# Actores derecha
RIGHT_X = LIM_X + LIM_W + 60
d.v("sonarqube",    A.actor("sonarqube")["nombre"],    PERSONA, RIGHT_X, 118, 40, 70)
d.v("prometheus",   A.actor("prometheus")["nombre"],   PERSONA, RIGHT_X, 218, 40, 70)
d.v("grafana",      A.actor("grafana")["nombre"],      PERSONA, RIGHT_X, 318, 40, 70)
d.v("alertmanager", A.actor("alertmanager")["nombre"], PERSONA, RIGHT_X, 430, 40, 70)

contenido(d, "sis", A["proyecto"]["nombre"], LIMITE, LIM_X, LIM_Y, LIM_W, LIM_H)

# Columna A: CU-33, CU-37, CU-38
caso(d, "CU-33", "CU-33", A.caso("CU-33")["nombre"], COL_A, 118, "sis")
# CU-37 y CU-38 fuera del alcance de 3 días
contenido(d, "CU-37", f"CU-37  {A.caso('CU-37')['nombre']}\n(fuera de los 3 días)", CASO_OOS,
          COL_A, 318, W, H_OOS, "sis")
contenido(d, "CU-38", f"CU-38  {A.caso('CU-38')['nombre']}\n(fuera de los 3 días)", CASO_OOS,
          COL_A, 430, W, H_OOS, "sis")

# Columna B: CU-34, CU-35, CU-36 (alineados con CU-33 y distribuidos)
caso(d, "CU-34", "CU-34", A.caso("CU-34")["nombre"], COL_B, 86, "sis")
caso(d, "CU-35", "CU-35", A.caso("CU-35")["nombre"], COL_B, 182, "sis")
caso(d, "CU-36", "CU-36", A.caso("CU-36")["nombre"], COL_B, 278, "sis")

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

# CU-33 →include→ CU-34, CU-35, CU-36
include(d, "CU-33", "CU-34", (1, 0.25), (0, 0.75))  # horizontal exacto: ambos a y=134 (centro del solape)
include(d, "CU-33", "CU-35", (1, 0.5), (0, 0.5))
include(d, "CU-33", "CU-36", (1, 0.7), (0, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
