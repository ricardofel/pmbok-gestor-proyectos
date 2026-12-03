"""Estados - Ciclo de vida de SolicitudCambio (vista lógica)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ESTADO, INICIAL, FINAL, titulo
from actividades import transicion
from paleta import AMARILLO, AMARILLO_B, VERDE, VERDE_B, ROJO, ROJO_B

SALIDA = Path(__file__).resolve().parents[2] / "01-vista-logica" / "estados-ciclo-de-vida-de-solicitudcambio.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
EST = A.estados("ciclo-solicitud-cambio")
TITULO_STR = f"Ciclo de vida: {EST['nombre']}"
SUBTITULO = "Vista lógica - Diagrama de estados UML"

# Layout: Pendiente arriba (centro), Aprobada / Rechazada abajo a cada lado
W_EST, H_EST = 180, 40
X_PEN, Y_PEN = 160, 110
X_APR, Y_APR = 60,  250
X_REC, Y_REC = 500, 250  # ampliado para que la etiqueta diagonal "rechazar" quepa

ANCHO = X_REC + W_EST + 80
ALTO  = Y_APR + H_EST + 120

d = Diagrama("est-cambio", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

d.v("ini", "", INICIAL, X_PEN + W_EST // 2 - 10, 76, 20, 20)
d.v("pendiente", "Pendiente", ESTADO + f"fillColor={AMARILLO};strokeColor={AMARILLO_B};",
    X_PEN, Y_PEN, W_EST, H_EST)
d.v("aprobada",  "Aprobada",  ESTADO + f"fillColor={VERDE};strokeColor={VERDE_B};",
    X_APR, Y_APR, W_EST, H_EST)
d.v("rechazada", "Rechazada", ESTADO + f"fillColor={ROJO};strokeColor={ROJO_B};",
    X_REC, Y_APR, W_EST, H_EST)

# Pseudo-fin: Aprobada y Rechazada son estados finales según el JSON
d.v("fin-apr", "", FINAL, X_APR + W_EST // 2 - 10, Y_APR + H_EST + 30, 20, 20)
d.v("fin-rec", "", FINAL, X_REC + W_EST // 2 - 10, Y_APR + H_EST + 30, 20, 20)

transicion(d, "t0", "ini", "pendiente", "", (0.5, 1), (0.5, 0))

for t in EST["transiciones"]:
    ids = {"Pendiente": "pendiente", "Aprobada": "aprobada", "Rechazada": "rechazada"}
    sid_de = ids[t["de"]]
    sid_a  = ids[t["a"]]
    accion = f" / {t['accion']}" if t.get("accion") else ""
    label  = f"{t['evento']}{accion}"
    transicion(d, f"t-{sid_de}-{sid_a}", sid_de, sid_a, label)

transicion(d, "tf-apr", "aprobada",  "fin-apr", "", (0.5, 1), (0.5, 0))
transicion(d, "tf-rec", "rechazada", "fin-rec", "", (0.5, 1), (0.5, 0))

d.guardar(SALIDA)
print("Generado", SALIDA)
