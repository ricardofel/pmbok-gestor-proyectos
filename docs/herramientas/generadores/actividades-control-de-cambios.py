"""Actividades - Control de cambios (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, AMARILLO, AMARILLO_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-control-de-cambios.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("control-cambios")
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

ANCHO = W_C * 3
ALTO = H_C + 55

d = Diagrama("act-cambios", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_ger = carril(d, "c-ger", PROC["carriles"][0], 0,     55, W_C, H_C, AZUL,     AZUL_B)
c_apr = carril(d, "c-apr", PROC["carriles"][1], W_C,   55, W_C, H_C, AMARILLO, AMARILLO_B)
c_svc = carril(d, "c-svc", PROC["carriles"][2], W_C*2, 55, W_C, H_C, VERDE,    VERDE_B)

# GER: ini → b1 → b2
d.v("ini", "", INICIAL, X_S, 50,  W_S, H_S, padre="c-ger")
d.v("b1",  "Registrar solicitud de cambio",             ACCION,  X_A, 100, W_A, H_A, padre="c-ger")
d.v("b2",  "Analizar impacto en alcance, cronograma y costo", ACCION, X_A, 180, W_A, H_A, padre="c-ger")

# APR: b3 → d1
d.v("b3",  "Evaluar la solicitud",                      ACCION,  X_A, 260, W_A, H_A, padre="c-apr")
d.v("d1",  "¿Solicitud aprobada?",                      DECISION, X_D, 340, W_D, H_D, padre="c-apr")

# Servicio: b4, b5, b6 → fin
d.v("b4",  "Crear nueva versión de la línea base",      ACCION,  X_A, 440, W_A, H_A, padre="c-svc")
d.v("b5",  "Registrar el rechazo con motivo",           ACCION,  X_A, 540, W_A, H_A, padre="c-svc")
d.v("b6",  "Registrar en la auditoría",                 ACCION,  X_A, 620, W_A, H_A, padre="c-svc")
d.v("fin", "", FINAL,  X_S, 680, W_S, H_S, padre="c-svc")

flujo(d, "f-ini-b1", "ini", "b1")
flujo(d, "f-b1-b2",  "b1",  "b2")
flujo(d, "f-b2-b3",  "b2",  "b3")
flujo(d, "f-b3-d1",  "b3",  "d1")
flujo(d, "f-d1-b4",  "d1",  "b4",  "[sí]")
flujo(d, "f-d1-b5",  "d1",  "b5",  "[no]")
flujo(d, "f-b4-b6",  "b4",  "b6")
flujo(d, "f-b5-b6",  "b5",  "b6")
flujo(d, "f-b6-fin", "b6",  "fin")

d.guardar(SALIDA)
print("Generado", SALIDA)
