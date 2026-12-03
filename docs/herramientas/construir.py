"""Reconstruye todo el proyecto: valida arquitectura.json, dibuja las secuencias BCE de sus escenarios, ejecuta los
generadores, valida los .drawio, exporta las imágenes a img/ y actualiza INDICE.md.

Uso (desde cualquier carpeta):
    python herramientas/construir.py                 # todo
    python herramientas/construir.py --solo login    # solo lo cuyo nombre contenga "login"
    python herramientas/construir.py --sin-img       # sin exportar imágenes (más rápido)
Cierra los PNG abiertos en un visor antes de exportar: Windows bloquea la escritura de archivos abiertos.
"""

import argparse
import os
import subprocess
import sys
from pathlib import Path

HERRAMIENTAS = Path(__file__).resolve().parent
PROYECTO = HERRAMIENTAS.parent
sys.path.insert(0, str(HERRAMIENTAS / "libreria"))

import arquitectura  # noqa: E402
import exportar  # noqa: E402
import validar  # noqa: E402

ESPECIFICACION = PROYECTO / "arquitectura.json"

VISTAS = sorted(p.name for p in PROYECTO.iterdir() if p.is_dir() and p.name[:2].isdigit())


def especificacion(filtro: str | None) -> int:
    """Valida arquitectura.json y dibuja una secuencia BCE por escenario. Devuelve el número de fallos."""
    if not ESPECIFICACION.exists():
        return 0
    arq = arquitectura.cargar(ESPECIFICACION)
    errores, avisos = arquitectura.validar(arq.datos)
    for e in errores:
        print(f"ERROR arquitectura.json: {e}")
    for a in avisos:
        print(f"AVISO arquitectura.json: {a}")
    if errores:
        return len(errores)
    destino = PROYECTO / "05-escenarios"
    destino.mkdir(exist_ok=True)
    for ruta, adv in arquitectura.escribir_secuencias(arq, destino):
        if filtro and filtro not in ruta.stem:
            continue
        print(f"OK    escenario {ruta.name}")
        for linea in adv:
            print(f"      {linea}")
    return 0


def generar(filtro: str | None) -> int:
    fallos = 0
    entorno = dict(os.environ, PYTHONIOENCODING="utf-8")
    for gen in sorted((HERRAMIENTAS / "generadores").glob("*.py")):
        if filtro and filtro not in gen.stem:
            continue
        r = subprocess.run([sys.executable, str(gen)], cwd=gen.parent, capture_output=True, text=True,
                           encoding="utf-8", env=entorno)
        if gen.read_text(encoding="utf-8").lstrip().startswith('"""PLANTILLA'):
            fallos += 1
            print(f"FALLO generador {gen.name}: sigue siendo la plantilla. Sustituye sus DATOS por los de "
                  "arquitectura.json y cambia el docstring inicial por el título del diagrama")
        elif r.returncode != 0:
            fallos += 1
            print(f"FALLO generador {gen.name}\n{r.stderr.strip()}")
        else:
            print(f"OK    generador {gen.name}")
            for linea in r.stdout.splitlines():
                if linea.startswith("AVISO"):
                    print(f"      {linea}")
    return fallos


def archivos_drawio() -> list[Path]:
    return [f for v in VISTAS for f in sorted((PROYECTO / v).glob("*.drawio"))]


def revisar(archivos) -> tuple[int, int]:
    fallos = avisos = 0
    for f in archivos:
        errores, adv = validar.revisar(f)
        rel = f.relative_to(PROYECTO)
        if errores:
            fallos += 1
            print(f"FALLO {rel}")
            for e in errores:
                print(f"   - {e}")
        elif adv:
            avisos += 1
            print(f"AVISO {rel}")
            for a in adv:
                print(f"   - {a}")
        else:
            print(f"OK    {rel}")
    return fallos, avisos


def imagenes(archivos) -> int:
    cli = exportar.buscar_drawio()
    if not cli:
        print("No encuentro draw.io Desktop: no se exportan imágenes (winget install JGraph.Draw o variable DRAWIO_CLI).")
        print("AVISO SIN REVISIÓN VISUAL: sin PNG nadie ha mirado estos diagramas; el validador no sustituye a la vista. "
              "No los des por buenos: instala draw.io Desktop (gratis) o pide al usuario que los abra y los revise.")
        return 0
    fallos = 0
    for f in archivos:
        destino = PROYECTO / "img" / f.parent.name / (f.stem + ".png")
        try:
            exportar.exportar(cli, f, "png", 2.0, True, destino)
            print(f"IMG   {destino.relative_to(PROYECTO)}")
        except Exception as exc:  # noqa: BLE001
            fallos += 1
            print(f"FALLO imagen {f.name}: {exc} (¿está abierta en un visor?)")
    return fallos


def indice(archivos) -> None:
    nombre = PROYECTO.name
    if ESPECIFICACION.exists():
        nombre = arquitectura.cargar(ESPECIFICACION).datos.get("proyecto", {}).get("nombre", nombre)
    lineas = [f"# Índice de diagramas - {nombre}", ""]
    for v in VISTAS:
        propios = [f for f in archivos if f.parent.name == v]
        lineas += [f"## {v}", ""]
        if not propios:
            lineas += ["_Sin diagramas todavía._", ""]
        for f in propios:
            lineas += [f"### {f.stem}", "", f"Fuente: [{v}/{f.name}]({v}/{f.name})", "",
                       f"![{f.stem}](img/{v}/{f.stem}.png)", ""]
    (PROYECTO / "INDICE.md").write_text("\n".join(lineas), encoding="utf-8")


def main() -> int:
    for flujo in (sys.stdout, sys.stderr):  # tildes bien aunque la salida vaya por tubería (Windows usa cp1252)
        if hasattr(flujo, "reconfigure"):
            flujo.reconfigure(encoding="utf-8", errors="replace")
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--solo")
    ap.add_argument("--sin-img", action="store_true")
    args = ap.parse_args()
    fallos = especificacion(args.solo)
    if fallos:
        print("\nCorrige arquitectura.json antes de construir.")
        return 1
    fallos = generar(args.solo)
    archivos = archivos_drawio()
    f2, avisos = revisar(archivos)
    f3 = 0 if args.sin_img else imagenes(archivos)
    indice(archivos)
    print(f"\n{len(archivos)} diagramas, {avisos} con avisos, {fallos + f2 + f3} fallos")
    return 1 if fallos + f2 + f3 else 0


if __name__ == "__main__":
    sys.exit(main())
