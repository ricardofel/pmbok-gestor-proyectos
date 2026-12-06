"""Actividades - Conformidad de entregables (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-conformidad-de-entregables.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("conformidad-entregables")
TITULO_STR = f"Proceso: {PROC['nombre']}"
SUBTITULO = "Vista de procesos - Diagrama de actividades UML"

W_C = 300
H_C = 700
W_A, H_A = 200, 40
W_D, H_D = 60, 60
W_S, H_S = 20, 20
X_A = (W_C - W_A) // 2
X_D = (W_C - W_D) // 2
X_S = (W_C - W_S) // 2

ANCHO = W_C * 2
ALTO = H_C + 55

d = Diagrama("act-conformidad", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_mie = carril(d, "c-mie", PROC["carriles"][0], 0,   55, W_C, H_C, AZUL,  AZUL_B)
c_ger = carril(d, "c-ger", PROC["carriles"][1], W_C, 55, W_C, H_C, VERDE, VERDE_B)

# Miembro: ini → c1
d.v("ini", "", INICIAL, X_S, 50, W_S, H_S, padre="c-mie")
d.v("c1",  "Terminar el entregable",          ACCION, X_A, 100, W_A, H_A, padre="c-mie")

# Gerente: c2 → c3 → d1 → (c4 | c5)
d.v("c2",  "Presentar el entregable al cliente",    ACCION,  X_A, 180, W_A, H_A, padre="c-ger")
d.v("c3",  "Registrar conformidad con evidencia",   ACCION,  X_A, 260, W_A, H_A, padre="c-ger")
d.v("d1",  "¿El cliente acepta?",                   DECISION, X_D, 340, W_D, H_D, padre="c-ger")
d.v("c4",  "Marcar entregable como aceptado",       ACCION,  X_A, 440, W_A, H_A, padre="c-ger")
d.v("c5",  "Registrar motivo de rechazo",           ACCION,  X_A, 540, W_A, H_A, padre="c-ger")
d.v("fin", "", FINAL,  X_S, 620, W_S, H_S, padre="c-ger")

# Miembro: c6 (retomar)
d.v("c6",  "Retomar el trabajo del entregable",     ACCION, X_A, 540, W_A, H_A, padre="c-mie")

flujo(d, "f-ini-c1", "ini", "c1")
flujo(d, "f-c1-c2",  "c1",  "c2")
flujo(d, "f-c2-c3",  "c2",  "c3")
flujo(d, "f-c3-d1",  "c3",  "d1")
flujo(d, "f-d1-c4",  "d1",  "c4",  "[sí]")
flujo(d, "f-c4-fin", "c4",  "fin")
flujo(d, "f-d1-c5",  "d1",  "c5",  "[no]")
flujo(d, "f-c5-c6",  "c5",  "c6")
flujo(d, "f-c6-c1",  "c6",  "c1",  "")    # loop back

d.guardar(SALIDA)
print("Generado", SALIDA)
