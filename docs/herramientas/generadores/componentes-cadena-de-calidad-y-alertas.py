"""Componentes - Cadena de calidad y alertas (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, paquete, titulo
from componentes import componente, dependencia
from paleta import VERDE, VERDE_B, AMARILLO, AMARILLO_B, MORADO, MORADO_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-cadena-de-calidad-y-alertas.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Cadena de calidad y alertas"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"

WC, HC = 180, 60
ANCHO, ALTO = 920, 600
d = Diagrama("cmp-calidad", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

def C(ident): return A.componente(ident)

# CI/CD externo (y=80)
paquete(d, "pkg-ci", "CI/CD", 20, 65, 240, 90, AMARILLO, AMARILLO_B)
componente(d, "gha", "GitHub Actions", C("gha")["detalle"], 50, 90, WC, HC, AMARILLO, AMARILLO_B, estereotipo="externo", icono=False)

# Calidad (y=190)
paquete(d, "pkg-cal", "Calidad y observabilidad", 20, 180, 900, 90, VERDE, VERDE_B, lado="right")  # tab a la derecha: evita cruce con columna x=140
componente(d, "aest", "Análisis estático",    C("analisis-estatico")["detalle"], 50,  205, WC, HC, VERDE, VERDE_B)
componente(d, "prue", "Pruebas automatizadas",C("pruebas")["detalle"],           250, 205, WC, HC, VERDE, VERDE_B)
componente(d, "carg", "Prueba de carga",      C("prueba-carga")["detalle"],      450, 205, WC, HC, VERDE, VERDE_B)
componente(d, "sqc",  "SonarQube",            C("sonarqube-c")["detalle"],       650, 205, WC, HC, VERDE, VERDE_B, estereotipo="externo", icono=False)

# Observabilidad (y=290)
paquete(d, "pkg-obs", "Observabilidad", 20, 280, 900, 90, MORADO, MORADO_B)
componente(d, "promc", "Prometheus",   C("prometheus-c")["detalle"],   50,  305, WC, HC, MORADO, MORADO_B, estereotipo="externo", icono=False)
componente(d, "grafc", "Grafana",      C("grafana-c")["detalle"],      270, 305, WC, HC, MORADO, MORADO_B, estereotipo="externo", icono=False)  # x=270: gap 40px ≥ 34 para etiqueta PromQL
componente(d, "alertc","Alertmanager", C("alertmanager-c")["detalle"], 450, 305, WC, HC, GRIS,   GRIS_B,   estereotipo="externo", icono=False)  # OOS

# HTTP target (referencia a Controladores, en otra vista)
paquete(d, "pkg-ref", "HTTP (Núcleo)", 20, 380, 240, 90, GRIS, GRIS_B)
componente(d, "ctrl-ref", "Controladores", "(ver vista núcleo)", 50, 405, WC, HC, GRIS, GRIS_B)

# Dependencias
# gha→capa calidad: salen por el fondo para evitar cruce con tab del paquete (tab ahora a la derecha)
dependencia(d, "d-gha-aest",  "gha",   "aest",    "«trigger»", salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-gha-prue",  "gha",   "prue",    "«trigger»", salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-gha-sqc",   "gha",   "sqc",     "«trigger»", salida=(0.5, 1), entrada=(0.5, 0))
dependencia(d, "d-gha-carg",  "gha",   "carg",    "«trigger»", salida=(0.5, 1), entrada=(0.5, 0))
# carg→ctrl-ref: rodea alertc y grafc por la derecha a través de x=640
dependencia(d, "d-carg-ctrl", "carg",  "ctrl-ref","HTTP",        salida=(1, 0.5), entrada=(0.5, 0),
            puntos=[(640, 235), (640, 415), (140, 415)])
dependencia(d, "d-promc-carg","promc", "carg",    "pull (métricas)")
dependencia(d, "d-grafc-pro", "grafc", "promc",   "PromQL")
# promc→alertc: sale y entra por la base para pasar por debajo de grafc
dependencia(d, "d-promc-alrt","promc", "alertc",  "alertas",     salida=(0.5, 1), entrada=(0.5, 1),
            puntos=[(140, 385), (540, 385)])

d.guardar(SALIDA)
print("Generado", SALIDA)
