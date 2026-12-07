#!/usr/bin/env python3
"""Informe y comentario de la cadena de calidad del CI (spec 016, research R7).

Órdenes:
  generar   Lee coverage/junit.xml y coverage/clover.xml de Pest y, si hay servidor, la API de
            SonarQube. Escribe coverage/informe/ (resumen.md, comentario.md, JSON de SonarQube y
            copias de los XML). Variables: PASO_COMPOSER, PASO_PINT, PASO_LARASTAN, PASO_PEST,
            PASO_SONAR_PREPARAR, PASO_SONAR, PASO_ENTORNO, PASO_CARGA, PASO_METRICAS (resultados de
            los pasos), SONAR_HOST_URL, SONAR_TOKEN, SONAR_PROYECTO, GITHUB_SHA, GITHUB_SERVER_URL,
            GITHUB_REPOSITORY, GITHUB_RUN_ID. Si existe coverage/informe/rendimiento.json (lo deja
            rendimiento_ci.py, spec 011), añade la sección de rendimiento.
  comentar  Publica o actualiza el comentario del PR con coverage/informe/comentario.md.
            Variables: GITHUB_TOKEN, GITHUB_REPOSITORY, GITHUB_EVENT_PATH, GITHUB_API_URL,
            ENLACE_INFORME (URL del artefacto del informe) y ENLACE_CAPTURA (URL del artefacto
            con la captura del panel de Grafana).

Solo usa la biblioteca estándar de Python 3.
"""

from __future__ import annotations

import base64
import json
import os
import shutil
import sys
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from pathlib import Path
from typing import Any, Callable

MARCA = "<!-- ci-016:comentario -->"
MARCADOR_ENLACE = "{{ENLACE_INFORME}}"
MARCADOR_CAPTURA = "{{ENLACE_CAPTURA}}"

DIR_COBERTURA = Path("coverage")
DIR_INFORME = DIR_COBERTURA / "informe"

PASOS = [
    ("composer", "Dependencias (Composer)"),
    ("pint", "Formato (Pint)"),
    ("larastan", "Análisis estático (Larastan)"),
    ("pest", "Tests con cobertura (Pest)"),
    ("quality_gate", "Quality Gate (SonarQube)"),
    ("rendimiento", "Rendimiento (entorno, carga y métricas)"),
]

# Pasos de rendimiento (spec 011): qué decir si no hay medición, según el primero que no salió bien.
PASOS_RENDIMIENTO = [
    ("entorno", "el entorno temporal no arrancó", "el entorno temporal no se levantó"),
    ("carga", "la prueba de carga falló", "la prueba de carga no se ejecutó"),
    ("metricas", "no se pudieron recoger las métricas", "las métricas no se recogieron"),
]

# De mejor a peor, para la fila de rendimiento, que resume tres pasos.
GRAVEDAD = {"success": 0, "skipped": 1, "cancelled": 2, "failure": 3}

LINEA_CAPTURA = f"🖼️ [Captura del panel de Grafana]({MARCADOR_CAPTURA})"
SIN_CAPTURA = "⚠️ La captura del panel no está disponible."

TEXTO_PASO = {
    "success": "✅ correcto",
    "failure": "❌ falla",
    "cancelled": "⚪ cancelado",
    "skipped": "⏭️ no se ejecutó",
}

TEXTO_QG = {
    "OK": "✅ aprobado (OK)",
    "ERROR": "❌ no aprobado (ERROR)",
    "WARN": "⚠️ con avisos (WARN)",
    "NONE": "⚪ sin Quality Gate (NONE)",
}

NOMBRE_METRICA = {
    "coverage": "Cobertura",
    "new_coverage": "Cobertura del código nuevo",
    "new_violations": "Incidencias nuevas",
    "new_duplicated_lines_density": "Líneas duplicadas en código nuevo (%)",
    "new_security_hotspots_reviewed": "Puntos críticos revisados en código nuevo (%)",
    "software_quality_reliability_rating": "Fiabilidad (calificación)",
    "software_quality_security_rating": "Seguridad (calificación)",
    "software_quality_maintainability_rating": "Mantenibilidad (calificación)",
    "reliability_rating": "Fiabilidad (calificación)",
    "security_rating": "Seguridad (calificación)",
    "sqale_rating": "Mantenibilidad (calificación)",
    "duplicated_lines_density": "Líneas duplicadas (%)",
}

COMPARADOR = {"LT": "<", "GT": ">"}

METRICAS_INFORME = [
    "coverage",
    "ncloc",
    "duplicated_lines_density",
    "software_quality_reliability_issues",
    "software_quality_security_issues",
    "software_quality_maintainability_issues",
]

Peticion = Callable[..., Any]


# ---------------------------------------------------------------------------
# Lectura de los informes de Pest
# ---------------------------------------------------------------------------

def _leer_xml(ruta: Path) -> ET.Element | None:
    try:
        return ET.parse(ruta).getroot()
    except (OSError, ET.ParseError):
        return None


def resumen_junit(ruta: Path) -> dict[str, Any] | None:
    """Totales de la suite raíz del JUnit de Pest, o None si no hay informe legible."""
    raiz = _leer_xml(ruta)
    if raiz is None:
        return None
    suite = raiz if raiz.tag == "testsuite" else raiz.find("testsuite")
    if suite is None:
        return None
    total = int(suite.get("tests", 0))
    fallan = int(suite.get("failures", 0)) + int(suite.get("errors", 0))
    omitidos = int(suite.get("skipped", 0))
    return {
        "total": total,
        "pasan": total - fallan - omitidos,
        "fallan": fallan,
        "omitidos": omitidos,
        "tiempo": float(suite.get("time", 0)),
    }


def cobertura_clover(ruta: Path) -> float | None:
    """Porcentaje de líneas (sentencias) cubiertas del proyecto, con un decimal."""
    raiz = _leer_xml(ruta)
    if raiz is None:
        return None
    metricas = raiz.find("project/metrics")
    if metricas is None:
        return None
    sentencias = int(metricas.get("statements", 0))
    cubiertas = int(metricas.get("coveredstatements", 0))
    if sentencias == 0:
        return 100.0
    return round(cubiertas * 100 / sentencias, 1)


# ---------------------------------------------------------------------------
# Resultado de los pasos
# ---------------------------------------------------------------------------

def texto_paso(resultado: str) -> str:
    return TEXTO_PASO.get(resultado or "skipped", f"❔ {resultado}")


def resultado_quality_gate(pasos: dict[str, str]) -> str:
    """El paso del Quality Gate falla también si no se pudo preparar el servidor."""
    preparar = pasos.get("sonar_preparar", "skipped")
    if preparar != "success":
        return preparar
    return pasos.get("sonar", "skipped")


def resultado_rendimiento(pasos: dict[str, str]) -> str:
    """El peor de los pasos del entorno temporal, la carga y las métricas."""
    resultados = [pasos.get(clave) or "skipped" for clave, _, _ in PASOS_RENDIMIENTO]
    return max(resultados, key=lambda resultado: GRAVEDAD.get(resultado, GRAVEDAD["failure"]))


def motivo_sin_medicion(pasos: dict[str, str]) -> str:
    for clave, si_falla, si_no_se_ejecuto in PASOS_RENDIMIENTO:
        resultado = pasos.get(clave) or "skipped"
        if resultado == "success":
            continue
        if resultado == "cancelled":
            return "la ejecución se canceló"
        return si_falla if resultado == "failure" else si_no_se_ejecuto
    return "no hay resultados de rendimiento"


def _resultados(pasos: dict[str, str]) -> dict[str, str]:
    resultados = {clave: pasos.get(clave, "skipped") for clave, _ in PASOS}
    resultados["quality_gate"] = resultado_quality_gate(pasos)
    resultados["rendimiento"] = resultado_rendimiento(pasos)
    return resultados


def cadena_correcta(pasos: dict[str, str]) -> bool:
    return all(valor == "success" for valor in _resultados(pasos).values())


# ---------------------------------------------------------------------------
# Comentario y resumen
# ---------------------------------------------------------------------------

def _formato_numero(valor: Any) -> str:
    return "-" if valor in (None, "") else str(valor)


def _tabla_condiciones(quality_gate: dict[str, Any] | None) -> list[str]:
    condiciones = (quality_gate or {}).get("projectStatus", {}).get("conditions", [])
    if not condiciones:
        return []
    lineas = ["", "| Condición | Umbral (falla si) | Valor | Estado |", "|---|---|---|---|"]
    for c in condiciones:
        nombre = NOMBRE_METRICA.get(c.get("metricKey", ""), c.get("metricKey", "?"))
        umbral = f"{COMPARADOR.get(c.get('comparator', ''), c.get('comparator', ''))} " \
                 f"{c.get('errorThreshold', '')}"
        estado = "✅" if c.get("status") == "OK" else "❌"
        lineas.append(f"| {nombre} | {umbral} | {_formato_numero(c.get('actualValue'))} | {estado} |")
    return lineas


def _cifra(valor: Any, formato: str, sufijo: str = "") -> str:
    return "-" if valor is None else f"{valor:{formato}}{sufijo}"


def _titulo_rendimiento(rendimiento: dict[str, Any]) -> str:
    """Con la duración que midió k6; sin ella, la de la ventana (incluye el arranque del contenedor)."""
    ventana = rendimiento.get("ventana") or {}
    duracion = (rendimiento.get("k6") or {}).get("duracion_s") or ventana.get("duracion_s")
    if duracion is None:
        return "### Rendimiento"
    return f"### Rendimiento (carga de {duracion:.0f} s con {ventana.get('usuarios', '-')} usuarios)"


def _linea_recuento(metricas: dict[str, Any], rendimiento: dict[str, Any]) -> list[str]:
    peticiones = metricas.get("peticiones")
    if peticiones is None:
        return []
    enviadas = (rendimiento.get("k6") or {}).get("peticiones")
    diferencia = rendimiento.get("diferencia_recuento_pct")
    if enviadas is None or diferencia is None:
        return ["", f"Peticiones contadas por la app: {peticiones} (sin el resumen de k6 para comparar)."]
    return ["", f"Peticiones contadas por la app: {peticiones} de {enviadas} enviadas "
                f"(diferencia {diferencia:.1f} %)."]


def seccion_rendimiento(rendimiento: dict[str, Any] | None, pasos: dict[str, str]) -> list[str]:
    """Sección «Rendimiento» del comentario (spec 011, contracts/comentario-rendimiento.md)."""
    if rendimiento is None:
        return ["", "### Rendimiento", "", f"⚠️ No se midió: {motivo_sin_medicion(pasos)}"]

    m = rendimiento.get("metricas") or {}
    tasa = m.get("tasa_errores_pct")
    texto_tasa = "-" if tasa is None else f"{tasa:.2f} % ({m.get('errores')} de {m.get('peticiones')})"
    lineas = [
        "", _titulo_rendimiento(rendimiento), "",
        "| Métrica | Valor |", "|---|---|",
        f"| Latencia p95 | {_cifra(m.get('latencia_p95_ms'), '.0f', ' ms')} |",
        f"| Tasa de errores (5xx) | {texto_tasa} |",
        f"| Peticiones por segundo | {_cifra(m.get('peticiones_por_segundo'), '.1f')} |",
        f"| Memoria por petición (p95) | {_cifra(m.get('memoria_p95_mib'), '.1f', ' MiB')} |",
    ]
    lineas += _linea_recuento(m, rendimiento)
    if rendimiento.get("estado") != "ok" and rendimiento.get("motivo"):
        lineas += ["", f"⚠️ {rendimiento['motivo']}"]
    lineas += ["", LINEA_CAPTURA if rendimiento.get("captura") else SIN_CAPTURA]
    return lineas


def construir_comentario(datos: dict[str, Any]) -> str:
    pasos = _resultados(datos["pasos"])
    correcta = all(valor == "success" for valor in pasos.values())
    titulo = "✅ Cadena de calidad: correcta" if correcta else "❌ Cadena de calidad: con fallos"

    tests = datos.get("tests")
    texto_tests = (f"{tests['pasan']} pasan, {tests['fallan']} fallan, {tests['omitidos']} omitidos "
                   f"(de {tests['total']})") if tests else "sin datos"
    cobertura = datos.get("cobertura")
    texto_cobertura = f"{cobertura:.1f} %" if cobertura is not None else "sin datos"

    quality_gate = datos.get("quality_gate")
    estado_qg = (quality_gate or {}).get("projectStatus", {}).get("status")
    texto_qg = TEXTO_QG.get(estado_qg, "⚪ sin datos")

    lineas = [MARCA, f"## {titulo}", "", "| Paso | Resultado |", "|---|---|"]
    lineas += [f"| {nombre} | {texto_paso(pasos[clave])} |" for clave, nombre in PASOS]
    lineas += [
        "",
        f"**Tests:** {texto_tests} · **Cobertura de líneas:** {texto_cobertura}",
        "",
        f"**Quality Gate:** {texto_qg}",
    ]
    lineas += _tabla_condiciones(quality_gate)
    lineas += seccion_rendimiento(datos.get("rendimiento"), datos["pasos"])
    lineas += [
        "",
        f"{MARCADOR_ENLACE} [Ejecución]({datos.get('url_ejecucion', '')})",
        "",
        f"<sub>Commit {datos.get('sha', '')[:7]} · SonarQube efímero: el servidor ya no existe; "
        "el informe adjunto conserva el resultado (DE-12).</sub>",
    ]
    return "\n".join(lineas) + "\n"


def sustituir_enlace(cuerpo: str, url_artefacto: str) -> str:
    if url_artefacto:
        enlace = f"📄 [Informe completo (artefacto de la ejecución)]({url_artefacto}) ·"
    else:
        enlace = "⚠️ El informe no se pudo adjuntar ·"
    return cuerpo.replace(MARCADOR_ENLACE, enlace)


def sustituir_captura(cuerpo: str, url_artefacto: str) -> str:
    """Pone el enlace al artefacto con la captura del panel, o avisa de que no está."""
    if url_artefacto:
        return cuerpo.replace(MARCADOR_CAPTURA, url_artefacto)
    return cuerpo.replace(LINEA_CAPTURA, SIN_CAPTURA)


def _listado_incidencias(incidencias: dict[str, Any] | None) -> list[str]:
    lista = (incidencias or {}).get("issues", [])
    lineas = ["", f"## Incidencias de SonarQube ({(incidencias or {}).get('total', len(lista))})", ""]
    if not lista:
        return lineas + ["Ninguna."]
    lineas += ["| Severidad | Archivo | Línea | Regla | Mensaje |", "|---|---|---|---|---|"]
    for i in lista:
        impactos = ", ".join(f"{x.get('softwareQuality', '')} {x.get('severity', '')}"
                             for x in i.get("impacts", [])) or i.get("severity", "")
        archivo = i.get("component", "").split(":", 1)[-1]
        mensaje = i.get("message", "").replace("|", "\\|")
        lineas.append(f"| {impactos} | {archivo} | {i.get('line', '-')} | {i.get('rule', '')} "
                      f"| {mensaje} |")
    return lineas


def construir_resumen(datos: dict[str, Any], incidencias: dict[str, Any] | None,
                      medidas: dict[str, Any] | None) -> str:
    cuerpo = construir_comentario(datos).replace(MARCA + "\n", "", 1)
    cuerpo = cuerpo.replace(MARCADOR_ENLACE + " ", "")
    cuerpo = cuerpo.replace(LINEA_CAPTURA, "🖼️ Captura del panel: artefacto «panel-rendimiento» de esta ejecución.")
    lineas = [cuerpo, "## Medidas de SonarQube", ""]
    lista = (medidas or {}).get("component", {}).get("measures", [])
    if lista:
        lineas += ["| Métrica | Valor |", "|---|---|"]
        lineas += [f"| {m.get('metric')} | {_formato_numero(m.get('value'))} |" for m in lista]
    else:
        lineas.append("Sin datos.")
    lineas += _listado_incidencias(incidencias)
    return "\n".join(lineas) + "\n"


# ---------------------------------------------------------------------------
# Llamadas HTTP (SonarQube y GitHub)
# ---------------------------------------------------------------------------

def peticion_http(metodo: str, url: str, token: str, cuerpo: Any = None,
                  autenticacion: str = "Bearer") -> Any:
    """Petición JSON. Para SonarQube se usa autenticación básica con el token como usuario."""
    datos = json.dumps(cuerpo).encode("utf-8") if cuerpo is not None else None
    solicitud = urllib.request.Request(url, data=datos, method=metodo)
    if autenticacion == "Basic":
        credencial = base64.b64encode(f"{token}:".encode()).decode()
        solicitud.add_header("Authorization", f"Basic {credencial}")
    else:
        solicitud.add_header("Authorization", f"Bearer {token}")
        solicitud.add_header("Accept", "application/vnd.github+json")
        solicitud.add_header("X-GitHub-Api-Version", "2022-11-28")
    if datos is not None:
        solicitud.add_header("Content-Type", "application/json")
    with urllib.request.urlopen(solicitud, timeout=30) as respuesta:
        contenido = respuesta.read()
    return json.loads(contenido) if contenido else None


def consultar_sonarqube(servidor: str, token: str, proyecto: str) -> dict[str, Any]:
    """Quality Gate, medidas e incidencias; cada consulta que falle queda en None."""
    clave = urllib.parse.quote(proyecto)
    consultas = {
        "quality_gate": f"/api/qualitygates/project_status?projectKey={clave}",
        "medidas": f"/api/measures/component?component={clave}"
                   f"&metricKeys={','.join(METRICAS_INFORME)}",
        "incidencias": f"/api/issues/search?componentKeys={clave}&ps=500&resolved=false",
    }
    resultados: dict[str, Any] = {}
    for nombre, ruta in consultas.items():
        try:
            resultados[nombre] = peticion_http("GET", servidor.rstrip("/") + ruta, token,
                                               autenticacion="Basic")
        except (urllib.error.URLError, OSError, ValueError) as error:
            print(f"::warning::informe_ci: no se pudo consultar {nombre} en SonarQube: {error}",
                  file=sys.stderr)
            resultados[nombre] = None
    return resultados


def publicar_comentario(api: str, repositorio: str, pr: int, cuerpo: str, token: str,
                        peticion: Peticion = peticion_http) -> str:
    """Edita el comentario con la marca si existe; si no, crea uno. Devuelve la acción."""
    base = f"{api.rstrip('/')}/repos/{repositorio}/issues"
    pagina = 1
    while True:
        comentarios = peticion("GET", f"{base}/{pr}/comments?per_page=100&page={pagina}", token)
        if not comentarios:
            break
        for comentario in comentarios:
            if comentario.get("body", "").startswith(MARCA):
                peticion("PATCH", f"{base}/comments/{comentario['id']}", token, {"body": cuerpo})
                return "actualizado"
        if len(comentarios) < 100:
            break
        pagina += 1
    peticion("POST", f"{base}/{pr}/comments", token, {"body": cuerpo})
    return "creado"


def numero_pr(ruta_evento: str) -> int:
    with open(ruta_evento, encoding="utf-8") as archivo:
        return int(json.load(archivo)["pull_request"]["number"])


# ---------------------------------------------------------------------------
# Órdenes
# ---------------------------------------------------------------------------

def _pasos_del_entorno() -> dict[str, str]:
    return {clave: os.environ.get(f"PASO_{clave.upper()}", "")
            for clave in ("composer", "pint", "larastan", "pest", "sonar_preparar", "sonar",
                          "entorno", "carga", "metricas")}


def leer_rendimiento(ruta: Path) -> dict[str, Any] | None:
    """El resultado de rendimiento_ci.py medir, o None si no se midió."""
    try:
        datos = json.loads(ruta.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return None
    return datos if isinstance(datos, dict) else None


def _guardar_json(nombre: str, datos: Any) -> None:
    (DIR_INFORME / nombre).write_text(json.dumps(datos, ensure_ascii=False, indent=2),
                                      encoding="utf-8")


def generar() -> int:
    DIR_INFORME.mkdir(parents=True, exist_ok=True)
    for nombre in ("junit.xml", "clover.xml"):
        if (DIR_COBERTURA / nombre).is_file():
            shutil.copyfile(DIR_COBERTURA / nombre, DIR_INFORME / nombre)

    sonar: dict[str, Any] = {"quality_gate": None, "medidas": None, "incidencias": None}
    servidor, token = os.environ.get("SONAR_HOST_URL", ""), os.environ.get("SONAR_TOKEN", "")
    if servidor and token:
        sonar = consultar_sonarqube(servidor, token,
                                    os.environ.get("SONAR_PROYECTO", "pmbok-gestor-proyectos"))
    _guardar_json("quality-gate.json", sonar["quality_gate"])
    _guardar_json("medidas.json", sonar["medidas"])
    _guardar_json("incidencias.json", sonar["incidencias"])

    url_ejecucion = (f"{os.environ.get('GITHUB_SERVER_URL', 'https://github.com')}/"
                     f"{os.environ.get('GITHUB_REPOSITORY', '')}/actions/runs/"
                     f"{os.environ.get('GITHUB_RUN_ID', '')}")
    datos = {
        "pasos": _pasos_del_entorno(),
        "tests": resumen_junit(DIR_COBERTURA / "junit.xml"),
        "cobertura": cobertura_clover(DIR_COBERTURA / "clover.xml"),
        "quality_gate": sonar["quality_gate"],
        "rendimiento": leer_rendimiento(DIR_INFORME / "rendimiento.json"),
        "sha": os.environ.get("GITHUB_SHA", ""),
        "url_ejecucion": url_ejecucion,
    }
    (DIR_INFORME / "comentario.md").write_text(construir_comentario(datos), encoding="utf-8")
    resumen = construir_resumen(datos, sonar["incidencias"], sonar["medidas"])
    (DIR_INFORME / "resumen.md").write_text(resumen, encoding="utf-8")

    destino = os.environ.get("GITHUB_STEP_SUMMARY")
    if destino:
        with open(destino, "a", encoding="utf-8") as archivo:
            archivo.write(resumen)
    print(f"Informe generado en {DIR_INFORME}/")
    return 0


def comentar() -> int:
    obligatorias = ("GITHUB_TOKEN", "GITHUB_REPOSITORY", "GITHUB_EVENT_PATH")
    faltan = [v for v in obligatorias if not os.environ.get(v)]
    if faltan:
        print(f"::error::informe_ci: faltan variables: {', '.join(faltan)}", file=sys.stderr)
        return 1
    plantilla = DIR_INFORME / "comentario.md"
    if not plantilla.is_file():
        print("::error::informe_ci: no existe coverage/informe/comentario.md (ejecuta «generar»).",
              file=sys.stderr)
        return 1
    cuerpo = sustituir_enlace(plantilla.read_text(encoding="utf-8"),
                              os.environ.get("ENLACE_INFORME", ""))
    cuerpo = sustituir_captura(cuerpo, os.environ.get("ENLACE_CAPTURA", ""))
    try:
        accion = publicar_comentario(os.environ.get("GITHUB_API_URL", "https://api.github.com"),
                                     os.environ["GITHUB_REPOSITORY"],
                                     numero_pr(os.environ["GITHUB_EVENT_PATH"]),
                                     cuerpo, os.environ["GITHUB_TOKEN"])
    except (urllib.error.URLError, OSError, KeyError, ValueError) as error:
        print(f"::error::informe_ci: no se pudo publicar el comentario: {error}", file=sys.stderr)
        return 1
    print(f"Comentario del PR {accion}.")
    return 0


def main(argumentos: list[str]) -> int:
    ordenes = {"generar": generar, "comentar": comentar}
    if len(argumentos) != 1 or argumentos[0] not in ordenes:
        print("Uso: informe_ci.py generar|comentar", file=sys.stderr)
        return 2
    return ordenes[argumentos[0]]()


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
