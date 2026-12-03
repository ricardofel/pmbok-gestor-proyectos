"""Actividades - Ciclo SDD de una spec (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-ciclo-sdd-de-una-spec.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("ciclo-sdd")
TITULO_STR = f"Proceso: {PROC['nombre']}"
SUBTITULO = "Vista de procesos - Diagrama de actividades UML"

W_C = 320
H_C = 1000
W_A, H_A = 220, 40
W_D, H_D = 60, 60
W_S, H_S = 20, 20
X_A = (W_C - W_A) // 2
X_D = (W_C - W_D) // 2
X_S = (W_C - W_S) // 2

ANCHO = W_C * 2
ALTO = H_C + 55

d = Diagrama("act-sdd", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_dev = carril(d, "c-dev", PROC["carriles"][0], 0,   55, W_C, H_C, AZUL,  AZUL_B)
c_gha = carril(d, "c-gha", PROC["carriles"][1], W_C, 55, W_C, H_C, VERDE, VERDE_B)

# Desarrollador: ini → s1 → s2 → d1 (loop sí) → s3 → s4 → s5 → d2 (loop sí) → s6 → s7 → s9 → fin
d.v("ini", "", INICIAL, X_S, 50,  W_S, H_S, padre="c-dev")
d.v("s1",  "Especificar (speckit.specify)",         ACCION,  X_A,  110, W_A, H_A, padre="c-dev")
d.v("s2",  "Aclarar (speckit.clarify)",             ACCION,  X_A,  190, W_A, H_A, padre="c-dev")
d.v("d1",  "¿Quedan dudas abiertas?",               DECISION, X_D, 270, W_D, H_D, padre="c-dev")
d.v("s3",  "Planificar (speckit.plan)",             ACCION,  X_A,  380, W_A, H_A, padre="c-dev")
d.v("s4",  "Desglosar tareas (speckit.tasks)",      ACCION,  X_A,  460, W_A, H_A, padre="c-dev")
d.v("s5",  "Analizar consistencia (speckit.analyze)",ACCION, X_A,  540, W_A, H_A, padre="c-dev")
d.v("d2",  "¿Inconsistencias críticas?",            DECISION, X_D, 620, W_D, H_D, padre="c-dev")
d.v("s6",  "Implementar con TDD (speckit.implement)",ACCION, X_A,  730, W_A, H_A, padre="c-dev")
d.v("s7",  "Abrir Pull Request",                    ACCION,  X_A,  810, W_A, H_A, padre="c-dev")
d.v("s9",  "Integrar en main",                      ACCION,  X_A,  900, W_A, H_A, padre="c-dev")
d.v("fin", "", FINAL,  X_S, 960, W_S, H_S, padre="c-dev")

# GitHub Actions: s8 → d3 (loop no hacia s6)
d.v("s8",  "Ejecutar pipeline de calidad",          ACCION,  X_A,  810, W_A, H_A, padre="c-gha")
d.v("d3",  "¿Pipeline en verde?",                   DECISION, X_D, 890, W_D, H_D, padre="c-gha")

flujo(d, "f-ini-s1", "ini", "s1")
flujo(d, "f-s1-s2",  "s1",  "s2")
flujo(d, "f-s2-d1",  "s2",  "d1")
flujo(d, "f-d1-s2",  "d1",  "s2",  "[sí]")   # loop: quedas dudas
flujo(d, "f-d1-s3",  "d1",  "s3",  "[no]")
flujo(d, "f-s3-s4",  "s3",  "s4")
flujo(d, "f-s4-s5",  "s4",  "s5")
flujo(d, "f-s5-d2",  "s5",  "d2")
flujo(d, "f-d2-s3",  "d2",  "s3",  "[sí]")   # loop: inconsistencias
flujo(d, "f-d2-s6",  "d2",  "s6",  "[no]")
flujo(d, "f-s6-s7",  "s6",  "s7")
flujo(d, "f-s7-s8",  "s7",  "s8")
flujo(d, "f-s8-d3",  "s8",  "d3")
flujo(d, "f-d3-s6",  "d3",  "s6",  "[no]")   # loop: pipeline rojo
flujo(d, "f-d3-s9",  "d3",  "s9",  "[sí]")
flujo(d, "f-s9-fin", "s9",  "fin")

d.guardar(SALIDA)
print("Generado", SALIDA)
