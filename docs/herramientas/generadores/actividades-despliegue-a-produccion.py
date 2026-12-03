"""Actividades - Despliegue a producción (fuera de los 3 días) (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, FINAL_FLUJO, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-despliegue-a-produccion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("despliegue-produccion")
TITULO_STR = f"Proceso: {PROC['nombre']}"
SUBTITULO = "Vista de procesos - Diagrama de actividades UML (fuera de los 3 días)"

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

d = Diagrama("act-deploy", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_dev = carril(d, "c-dev", PROC["carriles"][0], 0,     55, W_C, H_C, GRIS, GRIS_B)
c_gha = carril(d, "c-gha", PROC["carriles"][1], W_C,   55, W_C, H_C, GRIS, GRIS_B)
c_run = carril(d, "c-run", PROC["carriles"][2], W_C*2, 55, W_C, H_C, GRIS, GRIS_B)

# Desarrollador: ini → e1
d.v("ini", "", INICIAL, X_S, 50,  W_S, H_S, padre="c-dev")
d.v("e1",  "Integrar el PR en la rama principal",     ACCION, X_A, 110, W_A, H_A, padre="c-dev")

# GitHub Actions: e2 → d1
d.v("e2",  "Construir la imagen de la app",           ACCION,  X_A, 190, W_A, H_A, padre="c-gha")
d.v("d1",  "¿Es la rama principal?",                  DECISION, X_D, 270, W_D, H_D, padre="c-gha")
d.v("ff",  "", FINAL_FLUJO, X_S, 370, W_S, H_S, padre="c-gha")  # fin de flujo [no]

# Runner: e3 → e4 → e5 → fin
d.v("e3",  "Descargar imágenes (docker compose pull)",ACCION, X_A, 350, W_A, H_A, padre="c-run")
d.v("e4",  "Levantar servicios (docker compose up)",  ACCION, X_A, 440, W_A, H_A, padre="c-run")
d.v("e5",  "Actualizar paneles y reglas de alerta",   ACCION, X_A, 530, W_A, H_A, padre="c-run")
d.v("fin", "", FINAL,  X_S, 610, W_S, H_S, padre="c-run")

flujo(d, "f-ini-e1", "ini", "e1")
flujo(d, "f-e1-e2",  "e1",  "e2")
flujo(d, "f-e2-d1",  "e2",  "d1")
flujo(d, "f-d1-ff",  "d1",  "ff",  "[no]")
flujo(d, "f-d1-e3",  "d1",  "e3",  "[sí]")
flujo(d, "f-e3-e4",  "e3",  "e4")
flujo(d, "f-e4-e5",  "e4",  "e5")
flujo(d, "f-e5-fin", "e5",  "fin")

d.guardar(SALIDA)
print("Generado", SALIDA)
