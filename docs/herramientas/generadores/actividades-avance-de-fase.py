"""Actividades - Avance de fase (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, AMARILLO, AMARILLO_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-avance-de-fase.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("avance-fase")
TITULO_STR = f"Proceso: {PROC['nombre']}"
SUBTITULO = "Vista de procesos - Diagrama de actividades UML"

W_C = 300
H_C = 1050
W_A, H_A = 200, 40    # acción
W_D, H_D = 60, 60     # decisión
W_S, H_S = 20, 20     # inicial/final
X_A = (W_C - W_A) // 2   # 50
X_D = (W_C - W_D) // 2   # 120
X_S = (W_C - W_S) // 2   # 140

ANCHO = W_C * 3
ALTO = H_C + 55

d = Diagrama("act-avance", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_ger = carril(d, "c-ger",  PROC["carriles"][0], 0,     55, W_C, H_C, AZUL,     AZUL_B)
c_svc = carril(d, "c-svc",  PROC["carriles"][1], W_C,   55, W_C, H_C, VERDE,    VERDE_B)
c_apr = carril(d, "c-apr",  PROC["carriles"][2], W_C*2, 55, W_C, H_C, AMARILLO, AMARILLO_B)

# GER: ini → a1 → a2
d.v("ini", "", INICIAL,  X_S, 50,  W_S, H_S, padre="c-ger")
d.v("a1",  "Completar entregables de la fase",    ACCION, X_A, 100, W_A, H_A, padre="c-ger")
d.v("a2",  "Proponer avance de fase",             ACCION, X_A, 180, W_A, H_A, padre="c-ger")

# Servicio: a3 → d1 → (a4 | a5) → a7 → d3 → (a8 | a9) → fin
d.v("a3",  "Verificar entregables obligatorios",  ACCION, X_A,  260, W_A, H_A, padre="c-svc")
d.v("d1",  "¿Entregables completos?",             DECISION, X_D, 340, W_D, H_D, padre="c-svc")
d.v("a4",  "Mostrar entregables pendientes",      ACCION, X_A,  440, W_A, H_A, padre="c-svc")
d.v("a7",  "Registrar aprobación y auditar",      ACCION, X_A,  540, W_A, H_A, padre="c-svc")
d.v("d3",  "¿Era la fase de Cierre?",             DECISION, X_D, 620, W_D, H_D, padre="c-svc")
d.v("a8",  "Activar la siguiente fase",           ACCION, X_A,  720, W_A, H_A, padre="c-svc")
d.v("a9",  "Archivar el proyecto en solo lectura",ACCION, X_A,  810, W_A, H_A, padre="c-svc")
d.v("a6",  "Registrar rechazo con comentario",    ACCION, X_A,  900, W_A, H_A, padre="c-svc")
d.v("fin", "", FINAL,  X_S, 980, W_S, H_S, padre="c-svc")

# APR: a5 → d2
d.v("a5",  "Revisar la propuesta",                ACCION,  X_A,  440, W_A, H_A, padre="c-apr")
d.v("d2",  "¿Aprueba el avance?",                 DECISION, X_D, 520, W_D, H_D, padre="c-apr")

# Flujos
flujo(d, "f-ini-a1", "ini", "a1")
flujo(d, "f-a1-a2",  "a1",  "a2")
flujo(d, "f-a2-a3",  "a2",  "a3")
flujo(d, "f-a3-d1",  "a3",  "d1")
flujo(d, "f-d1-a4",  "d1",  "a4",  "[no]")
flujo(d, "f-a4-a1",  "a4",  "a1",  "")          # loop back
flujo(d, "f-d1-a5",  "d1",  "a5",  "[sí]")
flujo(d, "f-a5-d2",  "a5",  "d2")
flujo(d, "f-d2-a6",  "d2",  "a6",  "[no]")
# Vuelta del rechazo: d2 -> a6 entra por el lado derecho de a6, así que a6 -> a1 sale por el izquierdo y sube por
# un pasillo propio en el carril del Gerente (a la derecha de a1 y a2) hasta el lado derecho de a1, que no usa nadie.
X_VUELTA = W_C - 20
Y_A6 = 55 + 900 + H_A / 2
Y_A1 = 55 + 100 + H_A / 2
flujo(d, "f-a6-a1",  "a6",  "a1",  "", salida=(0, 0.5), entrada=(1, 0.5), puntos=[(X_VUELTA, Y_A6), (X_VUELTA, Y_A1)])
flujo(d, "f-d2-a7",  "d2",  "a7",  "[sí]")
flujo(d, "f-a7-d3",  "a7",  "d3")
flujo(d, "f-d3-a8",  "d3",  "a8",  "[no]")
flujo(d, "f-a8-fin", "a8",  "fin")
flujo(d, "f-d3-a9",  "d3",  "a9",  "[sí]")
flujo(d, "f-a9-fin", "a9",  "fin")

d.guardar(SALIDA)
print("Generado", SALIDA)
