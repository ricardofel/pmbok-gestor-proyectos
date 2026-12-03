"""Diagramas de casos de uso: límite del sistema, paquetes, casos, actores y relaciones.

Los contenedores (límite y paquetes) tienen hijos con coordenadas relativas en draw.io. Para no calcularlas a mano,
`contenido()` recibe coordenadas ABSOLUTAS y las convierte. Usa siempre `contenido()` para todo lo que va dentro
de un contenedor, y los ayudantes de este módulo (`paquete_uc`, `caso`).
"""

from drawio import Diagrama

LIMITE = ("rounded=0;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;verticalAlign=top;fontStyle=1;"
          "fontSize=14;spacingTop=6;container=1;collapsible=0;")
CASO = "ellipse;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;fontSize=11;"
PERSONA = "shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;fontSize=11;"
# Actor con la etiqueta arriba: úsalo cuando las generalizaciones llegan por debajo
PERSONA_ETIQUETA_ARRIBA = PERSONA.replace("verticalLabelPosition=bottom;verticalAlign=top;",
                                          "verticalLabelPosition=top;verticalAlign=bottom;")
ASOCIACION = "endArrow=none;html=1;rounded=0;"
DEPENDENCIA = "endArrow=open;endSize=10;dashed=1;html=1;rounded=0;fontSize=11;labelBackgroundColor=#ffffff;"
GENERALIZACION = "endArrow=block;endFill=0;endSize=12;html=1;rounded=0;"
ANCLA = "endArrow=none;dashed=1;html=1;rounded=0;strokeColor=#666666;"


def contenido(d: Diagrama, ident, valor, estilo, x, y, w, h, padre="1"):
    """Como Diagrama.v, pero con coordenadas absolutas aunque el padre sea un contenedor.
    El registro de posiciones vive en el propio diagrama, así que no se mezcla entre diagramas."""
    origenes = d.__dict__.setdefault("_origenes", {"1": (0, 0)})
    px, py = origenes[padre]
    d.v(ident, valor, estilo, x - px, y - py, w, h, padre)
    origenes[ident] = (x, y)
    return ident


def paquete_uc(d: Diagrama, ident, nombre, x, y, w, h, relleno, borde, tab, padre):
    """Paquete (subsistema) dentro del límite del sistema."""
    estilo = (f"shape=folder;fontStyle=1;tabWidth={tab};tabHeight=24;tabPosition=left;html=1;whiteSpace=wrap;"
              "verticalAlign=top;align=left;spacingLeft=8;spacingTop=2;fontSize=12;container=1;collapsible=0;"
              f"fillColor={relleno};strokeColor={borde};")
    return contenido(d, ident, nombre, estilo, x, y, w, h, padre)


def caso(d: Diagrama, ident, codigo, nombre, x, y, padre, w=210, h=64):
    """Caso de uso: óvalo con el código en negrita y el nombre (infinitivo + objeto)."""
    return contenido(d, ident, f"<b>{codigo}</b><br>{nombre}", CASO, x, y, w, h, padre)


def lado(salida=None, entrada=None):
    estilo = ""
    if salida:
        estilo += f"exitX={salida[0]};exitY={salida[1]};exitDx=0;exitDy=0;"
    if entrada:
        estilo += f"entryX={entrada[0]};entryY={entrada[1]};entryDx=0;entryDy=0;"
    return estilo


def asociacion(d: Diagrama, actor, cu, entrada, salida=None):
    """Asociación actor - caso de uso. Los actores de la izquierda entran por el borde izquierdo del óvalo
    (entrada=(0, y)) y los de la derecha por el derecho (entrada=(1, y)); varía y para que no se encimen."""
    d.e(f"a-{actor}-{cu}", ASOCIACION + lado(salida, entrada), actor, cu)


def include(d: Diagrama, base, incluido, salida, entrada, puntos=None):
    """«include»: flecha discontinua DESDE el caso base HACIA el incluido."""
    d.e(f"inc-{base}-{incluido}", DEPENDENCIA + lado(salida, entrada), base, incluido, "«include»", puntos)


def extend(d: Diagrama, extension, base, salida, entrada, puntos=None):
    """«extend»: DESDE el caso que extiende HACIA el base. Pon la condición en una nota."""
    d.e(f"ext-{extension}-{base}", DEPENDENCIA + lado(salida, entrada), extension, base, "«extend»", puntos)


def generalizacion(d: Diagrama, hijo, padre, salida, entrada):
    """Generalización: del hijo hacia el padre (punta triangular vacía). Sirve para actores y casos de uso."""
    d.e(f"g-{hijo}-{padre}", GENERALIZACION + lado(salida, entrada), hijo, padre)
