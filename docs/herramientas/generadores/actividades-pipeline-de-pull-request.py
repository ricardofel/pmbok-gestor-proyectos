"""Actividades - Pipeline de Pull Request (vista de procesos)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ACCION, DECISION, INICIAL, FINAL, titulo
from actividades import carril, flujo
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, MORADO, MORADO_B

SALIDA = Path(__file__).resolve().parents[2] / "02-vista-procesos" / "actividades-pipeline-de-pull-request.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
PROC = A.proceso("pipeline-pr")
TITULO_STR = f"Proceso: {PROC['nombre']}"
SUBTITULO = "Vista de procesos - Diagrama de actividades UML"

W_C = 280
H_C = 900
W_A, H_A = 200, 40
W_D, H_D = 60, 60
W_S, H_S = 20, 20
X_A = (W_C - W_A) // 2
X_D = (W_C - W_D) // 2
X_S = (W_C - W_S) // 2

# El carril de GitHub Actions tiene dos columnas: la rama [no] (p5) a la izquierda y la rama [sí] (p6, p8, p9)
# a la derecha, para que p5 no comparta posición con p6 ni su flujo hacia p9 atraviese p6 o p8.
W_G = 2 * W_A + 120
X_NO = 30                 # columna de la rama [no] en el carril de GitHub Actions
X_SI = W_G - W_A - 30     # columna principal del carril de GitHub Actions

ANCHO = W_C * 3 + W_G
ALTO = H_C + 55

d = Diagrama("act-pr", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

c_dev = carril(d, "c-dev", PROC["carriles"][0], 0,     55, W_C, H_C, AZUL,     AZUL_B)
c_gha = carril(d, "c-gha", PROC["carriles"][1], W_C,   55, W_G, H_C, VERDE,    VERDE_B)
c_sq  = carril(d, "c-sq",  PROC["carriles"][2], W_C + W_G, 55, W_C, H_C, AMARILLO, AMARILLO_B)
c_pro = carril(d, "c-pro", PROC["carriles"][3], W_C*2 + W_G, 55, W_C, H_C, MORADO,   MORADO_B)

# Desarrollador: ini → p1 → p10 → fin
d.v("ini",  "", INICIAL, X_S, 50,  W_S, H_S, padre="c-dev")
d.v("p1",   "Abrir Pull Request",          ACCION,  X_A, 100, W_A, H_A, padre="c-dev")
d.v("p10",  "Revisar resultados",          ACCION,  X_A, 760, W_A, H_A, padre="c-dev")
d.v("fin",  "", FINAL,  X_S, 840, W_S, H_S, padre="c-dev")

# GitHub Actions: p2 → p3 → (gha pipeline) → p5 / p6 → p8 → p9
d.v("p2",   "Ejecutar análisis estático",         ACCION,  X_SI, 180, W_A, H_A, padre="c-gha")
d.v("p3",   "Ejecutar tests con cobertura",       ACCION,  X_SI, 260, W_A, H_A, padre="c-gha")
d.v("p5",   "Marcar check fallido y bloquear merge",ACCION, X_NO, 430, W_A, H_A, padre="c-gha")
d.v("p6",   "Levantar entorno efímero y ejecutar prueba de carga", ACCION, X_SI, 500, W_A, H_A, padre="c-gha")
d.v("p8",   "Exportar panel de Grafana",          ACCION,  X_SI, 660, W_A, H_A, padre="c-gha")
d.v("p9",   "Publicar comentario en el PR",       ACCION,  X_SI, 740, W_A, H_A, padre="c-gha")

# SonarQube: p4 → d1
d.v("p4",   "Analizar calidad y cobertura",       ACCION,  X_A, 340, W_A, H_A, padre="c-sq")
d.v("d1",   "¿Quality Gate aprobado?",            DECISION, X_D, 420, W_D, H_D, padre="c-sq")

# Prometheus: p7
d.v("p7",   "Recoger métricas",                   ACCION,  X_A, 580, W_A, H_A, padre="c-pro")

flujo(d, "f-ini-p1",  "ini", "p1")
flujo(d, "f-p1-p2",   "p1",  "p2")
flujo(d, "f-p2-p3",   "p2",  "p3")
flujo(d, "f-p3-p4",   "p3",  "p4")
flujo(d, "f-p4-d1",   "p4",  "d1")
flujo(d, "f-d1-p5",   "d1",  "p5",  "[no]")
flujo(d, "f-d1-p6",   "d1",  "p6",  "[sí]")
flujo(d, "f-p6-p7",   "p6",  "p7")
flujo(d, "f-p7-p8",   "p7",  "p8")
flujo(d, "f-p5-p9",   "p5",  "p9")
flujo(d, "f-p8-p9",   "p8",  "p9")
flujo(d, "f-p9-p10",  "p9",  "p10")
flujo(d, "f-p10-fin", "p10", "fin")

d.guardar(SALIDA)
print("Generado", SALIDA)
