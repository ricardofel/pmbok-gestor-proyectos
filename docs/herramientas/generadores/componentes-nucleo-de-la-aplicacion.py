"""Componentes - Núcleo de la aplicación (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, paquete, titulo
from componentes import componente, base_datos, dependencia
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, MORADO, MORADO_B, GRIS, GRIS_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-nucleo-de-la-aplicacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Núcleo de la aplicación"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"

WC, HC = 180, 60   # componente
ANCHO, ALTO = 1200, 720
d = Diagrama("cmp-nucleo", TITULO_STR, ANCHO, ALTO)
titulo(d, TITULO_STR, SUBTITULO)

def C(ident): return A.componente(ident)

# Capa HTTP (y=80)
paquete(d, "pkg-http",  "HTTP",         20,  65,  640, 90, AZUL,    AZUL_B)  # 640: cubre auth derecho=630
componente(d, "ctrl",   "Controladores",   C("controladores")["detalle"],   50,  90, WC, HC, AZUL,    AZUL_B)
componente(d, "freq",   "Form Requests",   C("form-requests")["detalle"],   290, 90, WC, HC, AZUL,    AZUL_B)  # x=290: gap 60px
componente(d, "auth",   "Autenticación",   C("autenticacion")["detalle"],   450, 90, WC, HC, AZUL,    AZUL_B)

# Capa Autorización (y=190) — tab a la derecha para que ctrl→s-fas no lo cruce
paquete(d, "pkg-aut", "Autorización",    20,  180, 440, 90, MORADO, MORADO_B, lado="right")
componente(d, "pol",  "Policies y Gates",C("policies")["detalle"],        250, 205, WC, HC, MORADO, MORADO_B)  # x=250: fuera de col ctrl

# Capa Negocio (y=290) — servicios espaciados 40 px para etiquetas
paquete(d, "pkg-neg",   "Negocio",      20,  280, 1120, 90, VERDE, VERDE_B)
componente(d, "s-fas",  "Svc. de fases",           C("svc-fases")["detalle"],        50,  305, WC, HC, VERDE, VERDE_B)
componente(d, "s-evm",  "Svc. de EVM",             C("svc-evm")["detalle"],          270, 305, WC, HC, VERDE, VERDE_B)  # gap 40 px
componente(d, "s-ind",  "Svc. de indicadores",     C("svc-indicadores")["detalle"],  490, 305, WC, HC, VERDE, VERDE_B)
componente(d, "s-lb",   "Svc. líneas base y cambios",C("svc-lineas-base")["detalle"],710, 305, WC, HC, VERDE, VERDE_B)
componente(d, "s-aud",  "Svc. de auditoría",       C("svc-auditoria")["detalle"],    930, 305, WC, HC, VERDE, VERDE_B)

# Capa Datos (y=400)
paquete(d, "pkg-dat",   "Datos",        20,  390, 1120, 90, AMARILLO, AMARILLO_B)
componente(d, "mdl",    "Modelos",     C("modelos")["detalle"],           50,  415, WC, HC, AMARILLO, AMARILLO_B)
base_datos(d, "mdb",    "MongoDB",     320, 415, 120, 60)  # x=320: gap 90 px ≥ 74

# Dependencias
dependencia(d, "d-ctrl-freq",  "ctrl",  "freq",  "«use»")
dependencia(d, "d-ctrl-pol",   "ctrl",  "pol",   "«use»")
dependencia(d, "d-ctrl-sfas",  "ctrl",  "s-fas", "«use»")  # misma col x=50, pol ya no cruza
dependencia(d, "d-ctrl-sevm",  "ctrl",  "s-evm", "«use»")  # diagonal libre: pol a x=250, x<253 en el cruce
# ctrl→s-ind y ctrl→s-lb cruzan pol en ruta natural: rodean por la izquierda (x=30) bajo los servicios
dependencia(d, "d-ctrl-sind",  "ctrl",  "s-ind", "«use»",  salida=(0, 0.5), entrada=(0.5, 1),
            puntos=[(30, 120), (30, 375), (580, 375)])
dependencia(d, "d-ctrl-slb",   "ctrl",  "s-lb",  "«use»",  salida=(0, 0.5), entrada=(0.5, 1),
            puntos=[(30, 120), (30, 375), (800, 375)])
dependencia(d, "d-auth-mdl",   "auth",  "mdl",   "«use»",  salida=(0.5, 1), entrada=(0, 0.5),
            puntos=[(540, 275), (15, 275), (15, 445)])  # rodea por arriba-izq evitando tab pkg-dat
dependencia(d, "d-auth-saud",  "auth",  "s-aud", "«use»")
dependencia(d, "d-pol-mdl",    "pol",   "mdl",   "«use»")  # diagonal libre tras mover pol a x=250
dependencia(d, "d-sfas-saud",  "s-fas", "s-aud", "«use»",  salida=(0.5, 1), entrada=(0.5, 1),
            puntos=[(140, 375), (1020, 375)])  # pasa bajo la capa Negocio
dependencia(d, "d-sfas-mdl",   "s-fas", "mdl",   "«use»")
dependencia(d, "d-slb-saud",   "s-lb",  "s-aud", "«use»")
dependencia(d, "d-slb-mdl",    "s-lb",  "mdl",   "«use»",  salida=(0.5, 1), entrada=(0.5, 0),
            puntos=[(800, 375), (140, 375)])
dependencia(d, "d-sind-sevm",  "s-ind", "s-evm", "«use»")
dependencia(d, "d-sind-mdl",   "s-ind", "mdl",   "«use»")
dependencia(d, "d-sevm-mdl",   "s-evm", "mdl",   "«use»")
dependencia(d, "d-saud-mdl",   "s-aud", "mdl",   "«use»",  salida=(0.5, 1), entrada=(0.5, 0),
            puntos=[(1020, 375), (140, 375)])
dependencia(d, "d-mdl-mdb",    "mdl",   "mdb",   "MongoDB wire")

d.guardar(SALIDA)
print("Generado", SALIDA)
