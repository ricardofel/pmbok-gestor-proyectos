#!/usr/bin/env python3
"""Métricas de la prueba de carga y captura del panel de Grafana (spec 011, research R9 y R10).

Orden:
  medir   Lee coverage/rendimiento/ventana.json y k6-resumen.json (los deja prueba-carga.sh),
          espera a que Prometheus tenga una muestra posterior al fin de la carga, calcula las
          métricas del periodo con los contadores al inicio y al fin, pide la captura del panel
          y escribe coverage/informe/rendimiento.json y coverage/rendimiento/panel-rendimiento.png.
          Sale con 0 si tiene las 4 métricas y la captura; si no, con 1 y el motivo en el JSON.
          Variables: PROMETHEUS_URL (http://127.0.0.1:19090), GRAFANA_URL (http://127.0.0.1:13000),
          GRAFANA_USUARIO y GRAFANA_CLAVE (admin/admin, las de desarrollo del entorno temporal),
          RENDIMIENTO_ESPERA_S (60) y RENDIMIENTO_PAUSA_S (2).

Las cuentas salen de los contadores, no de increase() ni rate(), que extrapolan en ventanas
cortas y no darían el recuento exacto que se compara con k6 (SC-002). Solo usa la biblioteca
estándar de Python 3.
"""

from __future__ import annotations

import base64
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from typing import Any, Callable, Protocol

DIR_RENDIMIENTO = Path("coverage") / "rendimiento"
DIR_INFORME = Path("coverage") / "informe"
RUTA_CAPTURA = DIR_RENDIMIENTO / "panel-rendimiento.png"

CONSULTA_MUESTRA = 'timestamp(up{job="app"})'
CONSULTA_CONTEOS = "sum by (codigo) (pmbok_http_duracion_segundos_count)"
CONSULTA_CUBOS_DURACION = "sum by (le) (pmbok_http_duracion_segundos_bucket)"
CONSULTA_CUBOS_MEMORIA = "sum by (le) (pmbok_http_memoria_pico_bytes_bucket)"

UID_PANEL = "pmbok-rendimiento"
CUANTIL = 0.95
MIB = 1024 * 1024
FIRMA_PNG = b"\x89PNG\r\n\x1a\n"
# La captura empieza un poco antes y acaba un poco después de la carga para que las gráficas
# no queden cortadas en los bordes (una muestra cada 15 s).
MARGEN_ANTES_S = 15
MARGEN_DESPUES_S = 30

MOTIVO_SIN_CARGA = "la carga no se ejecutó"
MOTIVO_CARGA_SIN_FIN = "la carga no terminó"
MOTIVO_PROMETHEUS = "Prometheus no respondió"
MOTIVO_SIN_MUESTRAS = "sin muestras después de la carga"
MOTIVO_SIN_PETICIONES = "la aplicación no registró peticiones durante la carga"
MOTIVO_SIN_CAPTURA = "no se pudo generar la captura"

METRICAS_VACIAS = {
    "peticiones": None,
    "errores": None,
    "tasa_errores_pct": None,
    "peticiones_por_segundo": None,
    "latencia_p95_ms": None,
    "memoria_p95_mib": None,
}


class ErrorDePrometheus(Exception):
    """Prometheus no respondió o respondió algo que no es un resultado válido."""


class ClienteDePrometheus(Protocol):
    def consulta(self, expresion: str, tiempo: float | None = None) -> list[dict[str, Any]]: ...


# ---------------------------------------------------------------------------
# Cuentas (funciones puras)
# ---------------------------------------------------------------------------

def cuantil(q: float, cubos: dict[float, float]) -> float | None:
    """Cuantil de un histograma acumulado {límite superior: recuento}, como histogram_quantile."""
    limites = sorted(cubos)
    if not limites or cubos[limites[-1]] <= 0:
        return None

    rango = q * cubos[limites[-1]]
    limite_anterior, recuento_anterior = 0.0, 0.0
    for posicion, limite in enumerate(limites):
        recuento = cubos[limite]
        if recuento >= rango:
            if limite == float("inf"):
                return limites[posicion - 1] if posicion > 0 else None
            if posicion == 0 and limite <= 0:
                return limite
            if recuento == recuento_anterior:
                return limite
            return limite_anterior + (limite - limite_anterior) * (rango - recuento_anterior) / (recuento - recuento_anterior)
        limite_anterior, recuento_anterior = limite, recuento
    return None


def series(resultado: list[dict[str, Any]], etiqueta: str,
           clave: Callable[[str], Any] = str) -> dict[Any, float]:
    """Vector de Prometheus → {valor de la etiqueta: valor}. «+Inf» se convierte con float()."""
    return {clave(serie["metric"].get(etiqueta, "")): float(serie["value"][1]) for serie in resultado}


def restar(fin: dict[Any, float], inicio: dict[Any, float]) -> dict[Any, float]:
    """Diferencia de contadores; si uno bajó (la app se reinició), cuenta desde cero."""
    diferencia = {}
    for clave, valor in fin.items():
        anterior = inicio.get(clave, 0.0)
        diferencia[clave] = valor - anterior if valor >= anterior else valor
    return diferencia


def _redondear(valor: float | None, decimales: int) -> float | None:
    return None if valor is None else round(valor, decimales)


def calcular(conteos: dict[str, float], cubos_duracion: dict[float, float],
             cubos_memoria: dict[float, float], duracion_s: float) -> dict[str, Any]:
    """Las 4 métricas del periodo a partir de las diferencias de los contadores."""
    peticiones = round(sum(conteos.values()))
    errores = round(sum(valor for codigo, valor in conteos.items() if codigo.startswith("5")))
    latencia = cuantil(CUANTIL, cubos_duracion) if peticiones else None
    memoria = cuantil(CUANTIL, cubos_memoria) if peticiones else None

    return {
        "peticiones": peticiones,
        "errores": errores,
        "tasa_errores_pct": round(errores / peticiones * 100, 2) if peticiones else None,
        "peticiones_por_segundo": round(peticiones / duracion_s, 1) if peticiones and duracion_s > 0 else None,
        "latencia_p95_ms": _redondear(None if latencia is None else latencia * 1000, 1),
        "memoria_p95_mib": _redondear(None if memoria is None else memoria / MIB, 2),
    }


def diferencia_recuento_pct(peticiones: int | None, peticiones_k6: int | None) -> float | None:
    """|app − k6| / k6 × 100 (SC-002)."""
    if peticiones is None or not peticiones_k6:
        return None
    return round(abs(peticiones - peticiones_k6) / peticiones_k6 * 100, 2)


# ---------------------------------------------------------------------------
# Archivos de la carga
# ---------------------------------------------------------------------------

def _leer_json(ruta: Path) -> Any:
    try:
        return json.loads(ruta.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return None


def leer_ventana(ruta: Path) -> dict[str, Any] | None:
    datos = _leer_json(ruta)
    return datos if isinstance(datos, dict) and "inicio" in datos else None


def _valor_k6(resumen: dict[str, Any], metrica: str, campo: str) -> float | None:
    valor = resumen.get("metrics", {}).get(metrica, {}).get("values", {}).get(campo)
    return float(valor) if isinstance(valor, (int, float)) else None


def cifras_k6(resumen: dict[str, Any]) -> dict[str, Any]:
    peticiones = _valor_k6(resumen, "http_reqs", "count")
    latencia = _valor_k6(resumen, "http_req_duration", "p(95)")
    fallidas = _valor_k6(resumen, "http_req_failed", "rate")
    duracion_ms = resumen.get("state", {}).get("testRunDurationMs")

    return {
        "peticiones": None if peticiones is None else round(peticiones),
        "latencia_p95_ms": _redondear(latencia, 1),
        "fallidas_pct": None if fallidas is None else round(fallidas * 100, 2),
        "duracion_s": round(duracion_ms / 1000, 1) if isinstance(duracion_ms, (int, float)) else None,
    }


def leer_k6(ruta: Path) -> dict[str, Any] | None:
    datos = _leer_json(ruta)
    return cifras_k6(datos) if isinstance(datos, dict) else None


# ---------------------------------------------------------------------------
# Prometheus y Grafana
# ---------------------------------------------------------------------------

class Prometheus:
    """Consultas instantáneas a la API HTTP de Prometheus."""

    def __init__(self, url: str, abrir: Callable[..., Any] = urllib.request.urlopen) -> None:
        self.url = url.rstrip("/")
        self.abrir = abrir

    def consulta(self, expresion: str, tiempo: float | None = None) -> list[dict[str, Any]]:
        parametros = {"query": expresion}
        if tiempo is not None:
            parametros["time"] = repr(float(tiempo))
        url = f"{self.url}/api/v1/query?{urllib.parse.urlencode(parametros)}"
        try:
            with self.abrir(url, timeout=10) as respuesta:
                datos = json.loads(respuesta.read())
        except (OSError, ValueError) as error:
            raise ErrorDePrometheus(str(error)) from error
        if not isinstance(datos, dict) or datos.get("status") != "success":
            raise ErrorDePrometheus(f"respuesta inesperada: {str(datos)[:200]}")
        return datos["data"]["result"]


def esperar_muestra(prometheus: ClienteDePrometheus, fin: float, limite_s: float = 60, pausa_s: float = 2,
                    reloj: Callable[[], float] = time.monotonic,
                    dormir: Callable[[float], None] = time.sleep) -> float | None:
    """Momento de la primera muestra de la app posterior a fin, o None si no llega a tiempo.

    Un fallo puntual de Prometheus no corta la espera; si sigue fallando al llegar al límite,
    se propaga su último error.
    """
    limite = reloj() + limite_s
    while True:
        try:
            resultado = prometheus.consulta(CONSULTA_MUESTRA)
            error = None
        except ErrorDePrometheus as fallo:
            resultado, error = [], fallo
        marca = float(resultado[0]["value"][1]) if resultado else None
        if marca is not None and marca > fin:
            return marca
        if reloj() >= limite:
            if error is not None:
                raise error
            return None
        dormir(pausa_s)


def capturar(url_grafana: str, usuario: str, clave: str, inicio: float, fin: float, destino: Path,
             intentos: int = 3, limite_s: float = 60, pausa_s: float = 5,
             abrir: Callable[..., Any] = urllib.request.urlopen,
             dormir: Callable[[float], None] = time.sleep) -> bool:
    """Pide al renderizador de Grafana el PNG del panel durante la carga (DE-16). Reintenta."""
    parametros = urllib.parse.urlencode({
        "orgId": 1,
        "from": int((inicio - MARGEN_ANTES_S) * 1000),
        "to": int((fin + MARGEN_DESPUES_S) * 1000),
        "width": 1600,
        "height": 900,
        "tz": "UTC",
    })
    url = f"{url_grafana.rstrip('/')}/render/d/{UID_PANEL}/rendimiento?{parametros}&kiosk"
    credencial = base64.b64encode(f"{usuario}:{clave}".encode()).decode()

    for intento in range(1, intentos + 1):
        solicitud = urllib.request.Request(url, headers={"Authorization": f"Basic {credencial}"})
        try:
            with abrir(solicitud, timeout=limite_s) as respuesta:
                tipo = respuesta.headers.get("Content-Type", "")
                imagen = respuesta.read()
            if tipo.startswith("image/png") and imagen.startswith(FIRMA_PNG):
                destino.parent.mkdir(parents=True, exist_ok=True)
                destino.write_bytes(imagen)
                return True
            print(f"Captura, intento {intento}: la respuesta no es una imagen ({tipo}).", file=sys.stderr)
        except OSError as error:
            print(f"Captura, intento {intento}: {error}", file=sys.stderr)
        if intento < intentos:
            dormir(pausa_s)
    return False


# ---------------------------------------------------------------------------
# Medición
# ---------------------------------------------------------------------------

def _resultado(ventana: dict[str, Any] | None, k6: dict[str, Any] | None) -> dict[str, Any]:
    datos_ventana = None
    if ventana is not None:
        fin = ventana.get("fin")
        datos_ventana = {
            "inicio": ventana.get("inicio"),
            "fin": fin,
            "duracion_s": round(fin - ventana["inicio"], 1) if isinstance(fin, (int, float)) else None,
            "usuarios": ventana.get("usuarios"),
        }
    return {
        "estado": "ok",
        "motivo": None,
        "ventana": datos_ventana,
        "metricas": dict(METRICAS_VACIAS),
        "k6": k6,
        "diferencia_recuento_pct": None,
        "captura": None,
    }


def _con_error(resultado: dict[str, Any], motivo: str) -> dict[str, Any]:
    return {**resultado, "estado": "error", "motivo": motivo}


def _diferencias(prometheus: ClienteDePrometheus, inicio: float, momento: float) -> tuple[dict, dict, dict]:
    def entre(expresion: str, etiqueta: str, clave: Callable[[str], Any]) -> dict[Any, float]:
        return restar(series(prometheus.consulta(expresion, momento), etiqueta, clave),
                      series(prometheus.consulta(expresion, inicio), etiqueta, clave))

    return (entre(CONSULTA_CONTEOS, "codigo", str),
            entre(CONSULTA_CUBOS_DURACION, "le", float),
            entre(CONSULTA_CUBOS_MEMORIA, "le", float))


def medir_rendimiento(prometheus: ClienteDePrometheus, ventana: dict[str, Any] | None,
                      k6: dict[str, Any] | None, capturar_panel: Callable[[float, float], bool],
                      esperar: Callable[[ClienteDePrometheus, float], float | None] = esperar_muestra
                      ) -> dict[str, Any]:
    """El contenido de rendimiento.json (data-model.md)."""
    resultado = _resultado(ventana, k6)
    if ventana is None:
        return _con_error(resultado, MOTIVO_SIN_CARGA)
    if not isinstance(ventana.get("fin"), (int, float)):
        return _con_error(resultado, MOTIVO_CARGA_SIN_FIN)

    inicio, fin = float(ventana["inicio"]), float(ventana["fin"])
    try:
        momento = esperar(prometheus, fin)
        if momento is None:
            return _con_error(resultado, MOTIVO_SIN_MUESTRAS)
        conteos, cubos_duracion, cubos_memoria = _diferencias(prometheus, inicio, momento)
    except ErrorDePrometheus as error:
        print(f"Prometheus: {error}", file=sys.stderr)
        return _con_error(resultado, MOTIVO_PROMETHEUS)

    duracion = (k6 or {}).get("duracion_s") or (fin - inicio)
    metricas = calcular(conteos, cubos_duracion, cubos_memoria, duracion)
    resultado = {
        **resultado,
        "metricas": metricas,
        "diferencia_recuento_pct": diferencia_recuento_pct(metricas["peticiones"], (k6 or {}).get("peticiones")),
    }
    if not metricas["peticiones"]:
        return _con_error(resultado, MOTIVO_SIN_PETICIONES)
    if not capturar_panel(inicio, fin):
        return _con_error(resultado, MOTIVO_SIN_CAPTURA)
    return {**resultado, "captura": RUTA_CAPTURA.as_posix()}


def _numero_del_entorno(nombre: str, por_defecto: float) -> float:
    try:
        return float(os.environ.get(nombre, por_defecto))
    except ValueError:
        return por_defecto


def _imprimir(resultado: dict[str, Any]) -> None:
    m = resultado["metricas"]
    print(f"Rendimiento: {m['peticiones']} peticiones, {m['errores']} errores 5xx "
          f"({m['tasa_errores_pct']} %), {m['peticiones_por_segundo']} pet./s, "
          f"latencia p95 {m['latencia_p95_ms']} ms, memoria p95 {m['memoria_p95_mib']} MiB; "
          f"diferencia con k6 {resultado['diferencia_recuento_pct']} %.")
    if resultado["estado"] != "ok":
        print(f"::error::rendimiento: {resultado['motivo']}")


def medir() -> int:
    espera = _numero_del_entorno("RENDIMIENTO_ESPERA_S", 60)
    pausa = _numero_del_entorno("RENDIMIENTO_PAUSA_S", 2)
    prometheus = Prometheus(os.environ.get("PROMETHEUS_URL", "http://127.0.0.1:19090"))
    grafana = os.environ.get("GRAFANA_URL", "http://127.0.0.1:13000")
    usuario = os.environ.get("GRAFANA_USUARIO", "admin")
    clave = os.environ.get("GRAFANA_CLAVE", "admin")

    resultado = medir_rendimiento(
        prometheus,
        leer_ventana(DIR_RENDIMIENTO / "ventana.json"),
        leer_k6(DIR_RENDIMIENTO / "k6-resumen.json"),
        capturar_panel=lambda inicio, fin: capturar(grafana, usuario, clave, inicio, fin, RUTA_CAPTURA,
                                                    pausa_s=pausa),
        esperar=lambda cliente, fin: esperar_muestra(cliente, fin, espera, pausa),
    )

    DIR_INFORME.mkdir(parents=True, exist_ok=True)
    (DIR_INFORME / "rendimiento.json").write_text(json.dumps(resultado, ensure_ascii=False, indent=2) + "\n",
                                                  encoding="utf-8")
    _imprimir(resultado)
    return 0 if resultado["estado"] == "ok" else 1


def main(argumentos: list[str]) -> int:
    if argumentos != ["medir"]:
        print("Uso: rendimiento_ci.py medir", file=sys.stderr)
        return 2
    return medir()


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
