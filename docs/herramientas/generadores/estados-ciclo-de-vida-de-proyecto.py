"""Estados - Ciclo de vida de Proyecto (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ESTADO, INICIAL, FINAL, titulo
from actividades import transicion
from paleta import AZUL, AZUL_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "estados-ciclo-de-vida-de-proyecto.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
EST = A.estados("ciclo-proyecto")
TITULO_STR = f"Ciclo de vida: {EST['nombre']}"
SUBTITULO = "Vista lógica - Diagrama de estados UML"

W_EST, H_EST = 220, 40
GAP_Y = 70
X0, Y0 = 60, 80
X_ST = X0 + W_EST // 2 - 10  # x del símbolo inicial/final

ANCHO = 400
ALTO = Y0 + 20 + 6 * (H_EST + GAP_Y) + 60

d = Diagrama("est-proyecto", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

# Pseudo-estado inicial
d.v("ini", "", INICIAL, X_ST, Y0, 20, 20)

estados = EST["estados"]
ys = {}
for i, nombre in enumerate(estados):
    sid = f"e{i}"
    y = Y0 + 40 + i * (H_EST + GAP_Y)
    relleno = AZUL if nombre != "Archivado" else "#f5f5f5"
    borde   = AZUL_B if nombre != "Archivado" else "#666666"
    d.v(sid, nombre, ESTADO + f"fillColor={relleno};strokeColor={borde};", X0, y, W_EST, H_EST)
    ys[nombre] = (sid, y)

# Pseudo-estado final (después de Archivado)
y_fin = Y0 + 40 + len(estados) * (H_EST + GAP_Y) - GAP_Y // 2
d.v("fin", "", FINAL, X_ST, y_fin, 20, 20)

# Transición inicial → primer estado
transicion(d, "t0", "ini", ys[estados[0]][0], "", (0.5, 1), (0.5, 0))

# Transiciones secuenciales
for t in EST["transiciones"]:
    sid_de = ys[t["de"]][0]
    sid_a  = ys[t["a"]][0]
    guarda = f" [{t['guarda']}]" if t.get("guarda") else ""
    accion = f" / {t['accion']}" if t.get("accion") else ""
    label  = f"{t['evento']}{guarda}{accion}"
    transicion(d, f"t-{sid_de}-{sid_a}", sid_de, sid_a, label, (0.5, 1), (0.5, 0))

# Transición final estado → pseudoestado final
transicion(d, "tf", ys["Archivado"][0], "fin", "", (0.5, 1), (0.5, 0))

d.guardar(SALIDA)
print("Generado", SALIDA)
