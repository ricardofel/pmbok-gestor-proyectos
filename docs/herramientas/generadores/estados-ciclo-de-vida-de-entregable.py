"""Estados - Ciclo de vida de Entregable (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ESTADO, INICIAL, FINAL, titulo
from actividades import transicion
from paleta import VERDE, VERDE_B, ROJO, ROJO_B, AZUL, AZUL_B, AMARILLO, AMARILLO_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "estados-ciclo-de-vida-de-entregable.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
EST = A.estados("ciclo-entregable")
TITULO_STR = f"Ciclo de vida: {EST['nombre']}"
SUBTITULO = "Vista lógica - Diagrama de estados UML"

# Layout: 2 columnas para evitar un diagrama muy alto
# "En trabajo" (col izq, fila 0) → "Presentado" (col der, fila 0)
# "Presentado" → "Aceptado" (col der, fila 1) [sí] / → "Rechazado" (col izq, fila 1) [no]
# "Rechazado" → "En trabajo" (loop)

W_EST, H_EST = 180, 40
X_COL_IZQ = 20
X_COL_DER = 600   # separación amplia: etiqueta diagonal más larga ~322 px cabe en el tramo resultante
Y_ROW0 = 110
Y_ROW1 = Y_ROW0 + H_EST + 90

ANCHO = X_COL_DER + W_EST + 80
ALTO  = Y_ROW1 + H_EST + 120

d = Diagrama("est-entregable", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

d.v("ini", "", INICIAL, X_COL_IZQ + W_EST // 2 - 10, 76, 20, 20)

PALETA = {
    "En trabajo": (AZUL, AZUL_B),
    "Presentado": (AMARILLO, AMARILLO_B),
    "Aceptado":   (VERDE, VERDE_B),
    "Rechazado":  (ROJO, ROJO_B),
}
POS = {
    "En trabajo": (X_COL_IZQ, Y_ROW0),
    "Presentado": (X_COL_DER, Y_ROW0),
    "Aceptado":   (X_COL_DER, Y_ROW1),
    "Rechazado":  (X_COL_IZQ, Y_ROW1),
}
IDS = {}
for nombre, (x, y) in POS.items():
    relleno, borde = PALETA[nombre]
    sid = nombre.lower().replace(" ", "-")
    IDS[nombre] = sid
    d.v(sid, nombre, ESTADO + f"fillColor={relleno};strokeColor={borde};", x, y, W_EST, H_EST)

d.v("fin", "", FINAL, X_COL_DER + W_EST // 2 - 10, Y_ROW1 + H_EST + 30, 20, 20)

# Transiciones desde el JSON
for t in EST["transiciones"]:
    sid_de = IDS[t["de"]]
    sid_a  = IDS[t["a"]]
    guarda = f" [{t['guarda']}]" if t.get("guarda") else ""
    accion = f" / {t['accion']}" if t.get("accion") else ""
    label  = f"{t['evento']}{guarda}{accion}"
    tid = f"t-{sid_de}-{sid_a}"
    transicion(d, tid, sid_de, sid_a, label)

# Inicial → En trabajo
transicion(d, "t0", "ini", IDS["En trabajo"], "", (0.5, 1), (0.5, 0))
# Aceptado → fin
transicion(d, "tf", IDS["Aceptado"], "fin", "", (0.5, 1), (0.5, 0))

d.guardar(SALIDA)
print("Generado", SALIDA)
