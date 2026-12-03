"""Componentes - Núcleo de la aplicación (vista de desarrollo)."""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "libreria"))

from drawio import Diagrama, ancho_pestana, hueco_para, paquete, titulo
from componentes import componente, base_datos, dependencia
from paleta import AZUL, AZUL_B, VERDE, VERDE_B, AMARILLO, AMARILLO_B, MORADO, MORADO_B

SALIDA = Path(__file__).resolve().parents[2] / "03-vista-desarrollo" / "componentes-nucleo-de-la-aplicacion.drawio"
from arquitectura import cargar
A = cargar(Path(__file__).resolve().parents[2] / "arquitectura.json")
TITULO_STR = "Componentes: Núcleo de la aplicación"
SUBTITULO = "Vista de desarrollo - Diagrama de componentes UML"
PLAN = next(p for p in A["diagramas"] if p["tipo"] == "componentes" and p["nombre"] == "Núcleo de la aplicación")

# Nombres abreviados en el dibujo (pendiente de decidir: aviso de fidelidad). Vaciar para usar los del JSON.
ABREVIADO = {"svc-fases": "Svc. de fases", "svc-evm": "Svc. de EVM", "svc-indicadores": "Svc. de indicadores",
             "svc-lineas-base": "Svc. líneas base y cambios", "svc-auditoria": "Svc. de auditoría"}

WC, HC = 200, 70
HX = hueco_para("«use»", "MongoDB wire") + 20   # entre columnas: caben las etiquetas de las rectas horizontales
HY = 150                                        # entre bandas: caben los codos de Controladores y sus etiquetas
HY_BD = 70                                      # Modelos -> MongoDB: cabe «MongoDB wire»
PKG_X, PKG_Y = 20, 70
ARRIBA, ABAJO, LADO = 40, 20, 30                # banda de la pestaña, margen inferior y margen lateral del paquete

# Rejilla (columna, banda) con ids de arquitectura.json. Ideas que evitan cruces y tramos superpuestos:
# - Controladores va encima del Servicio de indicadores (recta) y Form Requests a su lado (recta).
# - Auditoría queda entre fases y líneas base (las dos le llegan en recta) y bajo Autenticación (recta).
# - Policies y Gates, en la columna 0, y Autenticación bajan a Modelos por columnas sin otros servicios.
# - Modelos ocupa todo el ancho: cada servicio le llega en recta desde arriba.
CELDA = {
    "form-requests": (1, 0), "controladores": (2, 0), "autenticacion": (4, 0),
    "policies": (0, 1),
    "svc-evm": (1, 1), "svc-indicadores": (2, 1), "svc-fases": (3, 1), "svc-auditoria": (4, 1), "svc-lineas-base": (5, 1),
    "modelos": (0, 2), "mongodb": (3, 2),   # MongoDB, debajo de Modelos dentro de Datos
}
assert set(CELDA) == set(PLAN["incluye"]), "la disposición debe cubrir exactamente los componentes del plan"
COLUMNAS = 7   # la columna 6 queda libre para la línea Autenticación -> Modelos
xs = [PKG_X + LADO + c * (WC + HX) for c in range(COLUMNAS)]
ys = [PKG_Y + ARRIBA]
for _ in range(2):
    ys.append(ys[-1] + HC + ABAJO + HY + ARRIBA)

ANCHO_TOTAL = xs[-1] + WC + LADO + 20
d = Diagrama("cmp-nucleo", TITULO_STR, ANCHO_TOTAL, ys[2] + HC + HY_BD + 80 + ABAJO + 20)
titulo(d, TITULO_STR, SUBTITULO)


def caja(ident, nombre, c0, c1, banda, relleno, borde, alto=HC, lado="left"):
    x0 = xs[c0] - LADO
    paquete(d, ident, nombre, x0, ys[banda] - ARRIBA, xs[c1] + WC + LADO - x0, ARRIBA + alto + ABAJO, relleno, borde, lado=lado)


caja("pkg-http", "HTTP", 1, 4, 0, AZUL, AZUL_B)
caja("pkg-aut", "Autorización", 0, 0, 1, MORADO, MORADO_B)
caja("pkg-neg", "Negocio", 1, 6, 1, VERDE, VERDE_B)
caja("pkg-dat", "Datos", 0, 6, 2, AMARILLO, AMARILLO_B, alto=HC + HY_BD + 80)

COLOR = {"HTTP": (AZUL, AZUL_B), "Autorización": (MORADO, MORADO_B), "Negocio": (VERDE, VERDE_B),
         "Datos": (AMARILLO, AMARILLO_B)}
for ident, (col, banda) in CELDA.items():
    c = A.componente(ident)
    x, y = xs[col], ys[banda]
    if c["tipo"] == "base_datos":
        base_datos(d, ident, c["nombre"], x + (WC - 120) // 2, ys[2] + HC + HY_BD, 120, 80)
        continue
    w = xs[COLUMNAS - 1] + WC - x if ident == "modelos" else WC
    componente(d, ident, ABREVIADO.get(ident, c["nombre"]), c["detalle"], x, y, w, HC, *COLOR[c["capa"]])

# Controladores reparte sus dependencias hacia abajo en abanico: cada una sale por su propio punto del borde
# inferior (rectas sin tramos compartidos); la del Servicio de indicadores, justo debajo, sale por el centro.
ABANICO = {"policies": 0.1, "svc-evm": 0.3, "svc-indicadores": 0.5, "svc-fases": 0.7, "svc-lineas-base": 0.9}
# Vecinos en la misma fila: recta horizontal entre los bordes enfrentados
HORIZONTAL = {("controladores", "form-requests"), ("svc-indicadores", "svc-evm"),
              ("svc-fases", "svc-auditoria"), ("svc-lineas-base", "svc-auditoria")}

# Dependencias de arquitectura.json entre los componentes del plan
for dep in A["dependencias"]:
    de, a = dep["de"], dep["a"]
    if de not in CELDA or a not in CELDA:
        continue
    ident, rotulo = f"d-{de}-{a}", dep.get("interfaz", "«use»")
    if de == "controladores" and a in ABANICO:
        # A Policies entra por la derecha de su borde superior: la línea no pasa sobre la pestaña de Autorización
        dependencia(d, ident, de, a, rotulo, salida=(ABANICO[a], 1), entrada=(0.8 if a == "policies" else 0.5, 0))
    elif (de, a) in HORIZONTAL:
        dependencia(d, ident, de, a, rotulo, *d.enlace_h(de, a))
    else:   # el resto baja a Modelos (o a MongoDB): la ruta la calcula enlace_auto
        dependencia(d, ident, de, a, rotulo, auto=True)

d.guardar(SALIDA)
print("Generado", SALIDA)
