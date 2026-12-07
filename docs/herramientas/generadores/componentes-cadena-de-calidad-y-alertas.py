"""Componentes - Cadena de calidad y alertas (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ancho_pestana, hueco_para, paquete, titulo
from componentes import componente, dependencia
from paleta import VERDE, VERDE_B, AMARILLO, AMARILLO_B, MORADO, MORADO_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-cadena-de-calidad-y-alertas.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Cadena de calidad y alertas"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"

WC, HC = 180, 60
HX = hueco_para("«trigger»", "PromQL", "alertas", "HTTP") + 20   # entre columnas
HY_TRIGGER = 120     # de GitHub Actions a la fila de calidad: las cuatro etiquetas «trigger» quedan separadas
HY = 80              # entre las demás filas
PKG_X, PKG_Y = 20, 70
ARRIBA, ABAJO, ENTRE = 40, 20, 30   # banda de la pestaña, margen inferior y hueco entre paquetes
X0 = PKG_X + 40
xs = [X0 + c * (WC + HX) for c in range(4)]
centro = [x + WC / 2 for x in xs]

# Pestañas: «Calidad y observabilidad» y «HTTP (Núcleo)» van a la derecha, más allá del centro de la última
# columna, porque les llegan líneas desde arriba (las «trigger» y la HTTP de la prueba de carga).
TAB_CAL, TAB_REF = ancho_pestana("Calidad y observabilidad"), ancho_pestana("HTTP (Núcleo)")
FIN = max(xs[-1] + WC + 30, centro[-1] + 20 + max(TAB_CAL, TAB_REF))
PKG_W = FIN - PKG_X

y_ci = PKG_Y
y_gha = y_ci + ARRIBA
h_ci = ARRIBA + HC + ABAJO
y_cal = y_gha + HC + HY_TRIGGER - ARRIBA
y_fila_cal = y_cal + ARRIBA
h_cal = ARRIBA + HC + ABAJO
y_obs = y_cal + h_cal + ENTRE
y_fila_obs = y_obs + ARRIBA
HY_OBS = 70          # entre las dos filas de Observabilidad: caben «HTTP» y «SMTP» en vertical
y_fila_sim = y_fila_obs + HC + HY_OBS   # renderizador, Mailpit y la referencia a Autenticación (DE-15, DE-16)
h_obs = ARRIBA + HC + HY_OBS + HC + ABAJO

d = Diagrama("cmp-calidad", TITULO_STR, FIN + 20, y_obs + h_obs + 20)
titulo(d, TITULO_STR, SUBTITULO)


def C(ident): return A.componente(ident)


paquete(d, "pkg-ci", "CI/CD", PKG_X, y_ci, PKG_W, h_ci, AMARILLO, AMARILLO_B)
paquete(d, "pkg-cal", "Calidad y observabilidad", PKG_X, y_cal, PKG_W, h_cal, VERDE, VERDE_B, TAB_CAL, lado="right")
# Fila de abajo: Observabilidad en las tres primeras columnas y la referencia a Controladores en la cuarta,
# justo debajo de la Prueba de carga (su dependencia HTTP baja en línea recta).
paquete(d, "pkg-obs", "Observabilidad", PKG_X, y_obs, xs[2] + WC + 30 - PKG_X, h_obs, MORADO, MORADO_B)
paquete(d, "pkg-ref", "HTTP (Núcleo)", xs[3] - 30, y_obs, FIN - (xs[3] - 30), h_obs, GRIS, GRIS_B, TAB_REF, lado="right")

# GitHub Actions centrado sobre las cuatro piezas que dispara
x_gha = (centro[1] + centro[2]) / 2 - WC / 2
componente(d, "gha", C("gha")["nombre"], C("gha")["detalle"], x_gha, y_gha, WC, HC, AMARILLO, AMARILLO_B,
           estereotipo="externo", icono=False)
componente(d, "aest", C("analisis-estatico")["nombre"], C("analisis-estatico")["detalle"], xs[0], y_fila_cal, WC, HC, VERDE, VERDE_B)
componente(d, "prue", C("pruebas")["nombre"], C("pruebas")["detalle"], xs[1], y_fila_cal, WC, HC, VERDE, VERDE_B)
componente(d, "sqc", C("sonarqube-c")["nombre"], C("sonarqube-c")["detalle"], xs[2], y_fila_cal, WC, HC, VERDE, VERDE_B,
           estereotipo="externo", icono=False)
componente(d, "carg", C("prueba-carga")["nombre"], C("prueba-carga")["detalle"], xs[3], y_fila_cal, WC, HC, VERDE, VERDE_B)
# Observabilidad en cadena: Grafana -> Prometheus -> Alertmanager, en línea recta
componente(d, "grafc", C("grafana-c")["nombre"], C("grafana-c")["detalle"], xs[0], y_fila_obs, WC, HC, MORADO, MORADO_B,
           estereotipo="externo", icono=False)
componente(d, "promc", C("prometheus-c")["nombre"], C("prometheus-c")["detalle"], xs[1], y_fila_obs, WC, HC, MORADO, MORADO_B,
           estereotipo="externo", icono=False)
componente(d, "alertc", C("alertmanager-c")["nombre"], C("alertmanager-c")["detalle"], xs[2], y_fila_obs, WC, HC, GRIS, GRIS_B,
           estereotipo="externo", icono=False)
componente(d, "ctrl-ref", C("controladores")["nombre"], C("controladores")["detalle"] + " · ver vista núcleo", xs[3], y_fila_obs, WC, HC, GRIS, GRIS_B)
# Segunda fila: cada pieza bajo la que depende de ella, así sus dependencias bajan en línea recta;
# Autenticación (también capa HTTP) bajo Controladores, a la derecha de Mailpit.
componente(d, "render", C("renderizador-grafana")["nombre"], C("renderizador-grafana")["detalle"], xs[0], y_fila_sim, WC, HC, MORADO, MORADO_B,
           estereotipo="externo", icono=False)
componente(d, "mailpit", C("mailpit-c")["nombre"], C("mailpit-c")["detalle"], xs[2], y_fila_sim, WC, HC, GRIS, GRIS_B,
           estereotipo="externo", icono=False)
componente(d, "auth-ref", C("autenticacion")["nombre"], C("autenticacion")["detalle"] + " · ver vista núcleo", xs[3], y_fila_sim, WC, HC, GRIS, GRIS_B)

# Dependencias (arquitectura.json). Las «trigger» salen en abanico desde la base de GitHub Actions.
for ident, destino in (("d-gha-aest", "aest"), ("d-gha-prue", "prue"), ("d-gha-sqc", "sqc"), ("d-gha-carg", "carg")):
    dependencia(d, ident, "gha", destino, "«trigger»", salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-carg-ctrl", "carg",  "ctrl-ref", "HTTP",    auto=True)
dependencia(d, "d-grafc-pro", "grafc", "promc",    "PromQL",  auto=True)
dependencia(d, "d-promc-alrt","promc", "alertc",   "alertas", auto=True)
dependencia(d, "d-grafc-rend","grafc", "render",   "HTTP",    salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-alrt-mail", "alertc","mailpit",  "SMTP",    salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-auth-mail", "auth-ref", "mailpit", "SMTP",  salida=(0, 0.5), entrada=(1, 0.5))

d.guardar(SALIDA)
print("Generado", SALIDA)
