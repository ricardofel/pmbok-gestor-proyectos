"""Pruebas del cálculo de las métricas de la carga y de la captura del panel (spec 011, T015).

Ejecución: python -m unittest discover -s .github/scripts/tests -v
"""

import itertools
import json
import os
import sys
import tempfile
import threading
import unittest
import unittest.mock
import urllib.error
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import rendimiento_ci  # noqa: E402

INF = float("inf")
PNG = b"\x89PNG\r\n\x1a\n" + b"\x00" * 16

VENTANA = {"inicio": 1000.0, "fin": 1070.0, "usuarios": 10, "duracion_s": 60}

K6_RESUMEN = {
    "state": {"testRunDurationMs": 60_000},
    "metrics": {
        "http_reqs": {"values": {"count": 200, "rate": 3.3}},
        "http_req_duration": {"values": {"p(95)": 180.4}},
        "http_req_failed": {"values": {"rate": 0.0}},
    },
}


def vector(etiqueta: str, valores: dict) -> list:
    """Resultado de una consulta instantánea de Prometheus con una sola etiqueta."""
    return [{"metric": {etiqueta: clave}, "value": [1.0, str(valor)]} for clave, valor in valores.items()]


class PrometheusFalso:
    """Responde por (consulta, momento); con error=True, todas las consultas fallan."""

    def __init__(self, respuestas=None, muestras=None, error=False):
        self.respuestas = respuestas or {}
        self.muestras = list(muestras or [])
        self.error = error

    def consulta(self, expresion, tiempo=None):
        if self.error:
            raise rendimiento_ci.ErrorDePrometheus("conexión rechazada")
        if expresion == rendimiento_ci.CONSULTA_MUESTRA:
            marca = self.muestras.pop(0) if len(self.muestras) > 1 else self.muestras[0]
            return [{"metric": {}, "value": [marca, str(marca)]}]
        return self.respuestas.get((expresion, tiempo), [])


class PrometheusIntermitente(PrometheusFalso):
    """Falla las primeras consultas (tiempo agotado) y después responde como PrometheusFalso."""

    def __init__(self, fallos, **opciones):
        super().__init__(**opciones)
        self.fallos = fallos

    def consulta(self, expresion, tiempo=None):
        if self.fallos:
            self.fallos -= 1
            raise rendimiento_ci.ErrorDePrometheus("tiempo agotado")
        return super().consulta(expresion, tiempo)


def prometheus_de_una_carga() -> PrometheusFalso:
    """Antes de la carga: 10 peticiones. Al terminar (muestra en 1080): 210, 4 de ellas 500."""
    c, d, m = (rendimiento_ci.CONSULTA_CONTEOS, rendimiento_ci.CONSULTA_CUBOS_DURACION,
               rendimiento_ci.CONSULTA_CUBOS_MEMORIA)
    return PrometheusFalso(muestras=[1080.0], respuestas={
        (c, 1000.0): vector("codigo", {"200": 10}),
        (c, 1080.0): vector("codigo", {"200": 206, "500": 4}),
        (d, 1000.0): vector("le", {"0.1": 10, "0.5": 10, "1": 10, "+Inf": 10}),
        (d, 1080.0): vector("le", {"0.1": 110, "0.5": 190, "1": 210, "+Inf": 210}),
        (m, 1000.0): vector("le", {"1048576": 10, "2097152": 10, "+Inf": 10}),
        (m, 1080.0): vector("le", {"1048576": 60, "2097152": 210, "+Inf": 210}),
    })


class Cuantil(unittest.TestCase):
    def test_interpola_dentro_del_cubo_como_histogram_quantile(self):
        self.assertAlmostEqual(rendimiento_ci.cuantil(0.95, {0.1: 10, 0.5: 30, 1.0: 40, INF: 40}), 0.9)

    def test_el_primer_cubo_empieza_en_cero(self):
        self.assertAlmostEqual(rendimiento_ci.cuantil(0.5, {1.0: 10, INF: 10}), 0.5)

    def test_si_cae_en_infinito_devuelve_el_mayor_limite_finito(self):
        self.assertEqual(rendimiento_ci.cuantil(0.95, {0.1: 1, 0.5: 2, INF: 10}), 0.5)

    def test_sin_datos_no_hay_cuantil(self):
        self.assertIsNone(rendimiento_ci.cuantil(0.95, {}))
        self.assertIsNone(rendimiento_ci.cuantil(0.95, {0.1: 0, INF: 0}))


class Series(unittest.TestCase):
    def test_convierte_el_vector_en_un_diccionario_por_etiqueta(self):
        resultado = vector("le", {"0.5": 3, "+Inf": 7})

        self.assertEqual(rendimiento_ci.series(resultado, "le", float), {0.5: 3.0, INF: 7.0})

    def test_resta_las_series_y_cuenta_desde_cero_las_que_aparecen_al_final(self):
        diferencia = rendimiento_ci.restar({"200": 50.0, "500": 2.0}, {"200": 20.0})

        self.assertEqual(diferencia, {"200": 30.0, "500": 2.0})

    def test_si_el_contador_se_reinicio_toma_el_valor_final(self):
        self.assertEqual(rendimiento_ci.restar({"200": 5.0}, {"200": 40.0}), {"200": 5.0})


class Calculo(unittest.TestCase):
    def test_calcula_las_cuatro_metricas_del_periodo(self):
        metricas = rendimiento_ci.calcular(
            conteos={"200": 196.0, "302": 0.0, "500": 3.0, "503": 1.0},
            cubos_duracion={0.1: 100.0, 0.5: 180.0, 1.0: 200.0, INF: 200.0},
            cubos_memoria={1048576.0: 50.0, 2097152.0: 200.0, INF: 200.0},
            duracion_s=40.0,
        )

        self.assertEqual(metricas, {
            "peticiones": 200,
            "errores": 4,
            "tasa_errores_pct": 2.0,
            "peticiones_por_segundo": 5.0,
            "latencia_p95_ms": 750.0,
            "memoria_p95_mib": 1.93,
        })

    def test_sin_peticiones_no_hay_cifras(self):
        metricas = rendimiento_ci.calcular(conteos={}, cubos_duracion={}, cubos_memoria={}, duracion_s=60.0)

        self.assertEqual(metricas["peticiones"], 0)
        self.assertIsNone(metricas["tasa_errores_pct"])
        self.assertIsNone(metricas["peticiones_por_segundo"])
        self.assertIsNone(metricas["latencia_p95_ms"])

    def test_diferencia_del_recuento_con_k6(self):
        self.assertEqual(rendimiento_ci.diferencia_recuento_pct(198, 200), 1.0)
        self.assertEqual(rendimiento_ci.diferencia_recuento_pct(200, 200), 0.0)
        self.assertIsNone(rendimiento_ci.diferencia_recuento_pct(200, None))
        self.assertIsNone(rendimiento_ci.diferencia_recuento_pct(200, 0))


class Archivos(unittest.TestCase):
    def setUp(self):
        self.dir = Path(tempfile.mkdtemp())

    def test_lee_la_ventana_de_la_carga(self):
        (self.dir / "ventana.json").write_text(json.dumps(VENTANA))

        self.assertEqual(rendimiento_ci.leer_ventana(self.dir / "ventana.json"), VENTANA)

    def test_sin_ventana_o_ilegible_no_hay_ventana(self):
        (self.dir / "rota.json").write_text("{")

        self.assertIsNone(rendimiento_ci.leer_ventana(self.dir / "no-existe.json"))
        self.assertIsNone(rendimiento_ci.leer_ventana(self.dir / "rota.json"))

    def test_lee_las_cifras_del_resumen_de_k6(self):
        (self.dir / "k6.json").write_text(json.dumps(K6_RESUMEN))

        self.assertEqual(rendimiento_ci.leer_k6(self.dir / "k6.json"), {
            "peticiones": 200, "latencia_p95_ms": 180.4, "fallidas_pct": 0.0, "duracion_s": 60.0,
        })

    def test_sin_resumen_de_k6_no_hay_cifras_de_k6(self):
        self.assertIsNone(rendimiento_ci.leer_k6(self.dir / "no-existe.json"))


class EsperaDeLaMuestra(unittest.TestCase):
    def test_espera_hasta_que_prometheus_tiene_una_muestra_posterior_al_fin(self):
        prometheus = PrometheusFalso(muestras=[1060.0, 1065.0, 1082.5])
        pausas = []

        momento = rendimiento_ci.esperar_muestra(prometheus, 1070.0, limite_s=60, pausa_s=2,
                                                 reloj=lambda: 0.0, dormir=pausas.append)

        self.assertEqual(momento, 1082.5)
        self.assertEqual(pausas, [2, 2])

    def test_reintenta_si_prometheus_falla_un_momento(self):
        prometheus = PrometheusIntermitente(fallos=2, muestras=[1082.5])
        pausas = []

        momento = rendimiento_ci.esperar_muestra(prometheus, 1070.0, limite_s=60, pausa_s=2,
                                                 reloj=lambda: 0.0, dormir=pausas.append)

        self.assertEqual(momento, 1082.5)
        self.assertEqual(pausas, [2, 2])

    def test_si_prometheus_no_responde_hasta_el_limite_lanza_su_error(self):
        instantes = iter([0.0, 30.0, 61.0])

        with self.assertRaises(rendimiento_ci.ErrorDePrometheus):
            rendimiento_ci.esperar_muestra(PrometheusFalso(error=True), 1070.0, limite_s=60, pausa_s=2,
                                           reloj=lambda: next(instantes), dormir=lambda _: None)

    def test_se_rinde_al_pasar_el_limite(self):
        instantes = iter([0.0, 30.0, 61.0])

        momento = rendimiento_ci.esperar_muestra(PrometheusFalso(muestras=[1060.0]), 1070.0, limite_s=60,
                                                 pausa_s=2, reloj=lambda: next(instantes), dormir=lambda _: None)

        self.assertIsNone(momento)


class Medicion(unittest.TestCase):
    def medir(self, prometheus, captura_ok=True, ventana=VENTANA):
        return rendimiento_ci.medir_rendimiento(
            prometheus, ventana, rendimiento_ci.cifras_k6(K6_RESUMEN),
            capturar_panel=lambda inicio, fin: captura_ok,
            # Reloj que avanza 30 s en cada consulta: dos esperas sin muestra agotan el límite.
            esperar=lambda p, fin: rendimiento_ci.esperar_muestra(p, fin, 60, 0, itertools.count(0.0, 30.0).__next__,
                                                                  lambda _: None),
        )

    def test_mide_el_periodo_de_la_carga(self):
        resultado = self.medir(prometheus_de_una_carga())

        self.assertEqual(resultado["estado"], "ok")
        self.assertIsNone(resultado["motivo"])
        self.assertEqual(resultado["ventana"], {"inicio": 1000.0, "fin": 1070.0, "duracion_s": 70.0, "usuarios": 10})
        self.assertEqual(resultado["metricas"]["peticiones"], 200)
        self.assertEqual(resultado["metricas"]["errores"], 4)
        self.assertEqual(resultado["metricas"]["tasa_errores_pct"], 2.0)
        self.assertEqual(resultado["metricas"]["peticiones_por_segundo"], 3.3)
        self.assertEqual(resultado["metricas"]["latencia_p95_ms"], 750.0)
        self.assertEqual(resultado["diferencia_recuento_pct"], 0.0)
        self.assertEqual(resultado["captura"], "coverage/rendimiento/panel-rendimiento.png")

    def test_si_prometheus_no_responde_lo_dice(self):
        resultado = self.medir(PrometheusFalso(error=True))

        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "Prometheus no respondió")
        self.assertIsNone(resultado["metricas"]["latencia_p95_ms"])

    def test_sin_muestras_despues_de_la_carga_lo_dice(self):
        resultado = self.medir(PrometheusFalso(muestras=[1060.0]))

        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "sin muestras después de la carga")

    def test_si_la_carga_no_termino_no_consulta_nada(self):
        resultado = self.medir(PrometheusFalso(error=True), ventana={**VENTANA, "fin": None})

        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "la carga no terminó")

    def test_si_la_app_no_registro_peticiones_lo_dice(self):
        resultado = self.medir(PrometheusFalso(muestras=[1080.0]))

        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "la aplicación no registró peticiones durante la carga")

    def test_sin_captura_conserva_las_cifras_y_lo_dice(self):
        resultado = self.medir(prometheus_de_una_carga(), captura_ok=False)

        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "no se pudo generar la captura")
        self.assertEqual(resultado["metricas"]["peticiones"], 200)
        self.assertIsNone(resultado["captura"])


class RespuestaFalsa:
    def __init__(self, cuerpo, tipo="image/png"):
        self.cuerpo, self.headers = cuerpo, {"Content-Type": tipo}

    def __enter__(self):
        return self

    def __exit__(self, *_):
        return False

    def read(self):
        return self.cuerpo


class Captura(unittest.TestCase):
    def setUp(self):
        self.destino = Path(tempfile.mkdtemp()) / "panel.png"
        self.pedidas = []

    def capturar(self, respuestas):
        respuestas = iter(respuestas)

        def abrir(solicitud, timeout):
            self.pedidas.append(solicitud)
            respuesta = next(respuestas)
            if isinstance(respuesta, Exception):
                raise respuesta
            return respuesta

        return rendimiento_ci.capturar("http://grafana:3000", "admin", "secreto", 1000.0, 1070.0, self.destino,
                                       intentos=3, pausa_s=0, abrir=abrir, dormir=lambda _: None)

    def test_pide_el_panel_del_periodo_con_autenticacion_y_guarda_el_png(self):
        self.assertTrue(self.capturar([RespuestaFalsa(PNG)]))

        url = urlparse(self.pedidas[0].full_url)
        consulta = parse_qs(url.query, keep_blank_values=True)
        self.assertEqual(url.path, "/render/d/pmbok-rendimiento/rendimiento")
        self.assertEqual(consulta["from"], ["985000"])
        self.assertEqual(consulta["to"], ["1100000"])
        self.assertEqual(consulta["tz"], ["UTC"])
        self.assertIn("kiosk", consulta)
        self.assertTrue(self.pedidas[0].get_header("Authorization").startswith("Basic "))
        self.assertEqual(self.destino.read_bytes(), PNG)

    def test_reintenta_si_falla_un_intento(self):
        self.assertTrue(self.capturar([urllib.error.URLError("tiempo agotado"), RespuestaFalsa(PNG)]))
        self.assertEqual(len(self.pedidas), 2)

    def test_no_acepta_una_respuesta_que_no_es_una_imagen(self):
        respuestas = [RespuestaFalsa(b"<html>", "text/html")] * 3

        self.assertFalse(self.capturar(respuestas))
        self.assertEqual(len(self.pedidas), 3)
        self.assertFalse(self.destino.exists())


class ServidorFalso(BaseHTTPRequestHandler):
    """Prometheus y Grafana a la vez, para probar medir() de punta a punta."""

    prometheus = None
    rotas = False

    def do_GET(self):
        url = urlparse(self.path)
        if url.path == "/api/v1/query":
            if ServidorFalso.rotas:
                self.responder(500, b"error", "text/plain")
                return
            consulta = parse_qs(url.query)
            tiempo = float(consulta["time"][0]) if "time" in consulta else None
            datos = ServidorFalso.prometheus.consulta(consulta["query"][0], tiempo)
            cuerpo = json.dumps({"status": "success", "data": {"resultType": "vector", "result": datos}})
            self.responder(200, cuerpo.encode(), "application/json")
        elif url.path.startswith("/render/"):
            self.responder(200, PNG, "image/png")
        else:
            self.responder(404, b"", "text/plain")

    def responder(self, codigo, cuerpo, tipo):
        self.send_response(codigo)
        self.send_header("Content-Type", tipo)
        self.end_headers()
        self.wfile.write(cuerpo)

    def log_message(self, *_):
        pass


class MedicionDePuntaAPunta(unittest.TestCase):
    def setUp(self):
        self.servidor = ThreadingHTTPServer(("127.0.0.1", 0), ServidorFalso)
        threading.Thread(target=self.servidor.serve_forever, daemon=True).start()
        url = f"http://127.0.0.1:{self.servidor.server_address[1]}"
        ServidorFalso.prometheus, ServidorFalso.rotas = prometheus_de_una_carga(), False

        self.anterior = Path.cwd()
        self.dir = Path(tempfile.mkdtemp())
        os.chdir(self.dir)
        (self.dir / "coverage/rendimiento").mkdir(parents=True)
        (self.dir / "coverage/rendimiento/ventana.json").write_text(json.dumps(VENTANA))
        (self.dir / "coverage/rendimiento/k6-resumen.json").write_text(json.dumps(K6_RESUMEN))
        self.entorno = {"PROMETHEUS_URL": url, "GRAFANA_URL": url, "RENDIMIENTO_ESPERA_S": "2",
                        "RENDIMIENTO_PAUSA_S": "0"}

    def tearDown(self):
        os.chdir(self.anterior)
        self.servidor.shutdown()
        self.servidor.server_close()

    def ejecutar(self):
        with unittest.mock.patch.dict(os.environ, self.entorno):
            codigo = rendimiento_ci.main(["medir"])
        return codigo, json.loads((self.dir / "coverage/informe/rendimiento.json").read_text(encoding="utf-8"))

    def test_escribe_el_resultado_y_la_captura(self):
        codigo, resultado = self.ejecutar()

        self.assertEqual(codigo, 0)
        self.assertEqual(resultado["estado"], "ok")
        self.assertEqual(resultado["metricas"]["peticiones"], 200)
        self.assertEqual((self.dir / "coverage/rendimiento/panel-rendimiento.png").read_bytes(), PNG)

    def test_sale_con_error_y_deja_el_motivo_si_prometheus_falla(self):
        ServidorFalso.rotas = True

        codigo, resultado = self.ejecutar()

        self.assertEqual(codigo, 1)
        self.assertEqual(resultado["estado"], "error")
        self.assertEqual(resultado["motivo"], "Prometheus no respondió")

    def test_uso_incorrecto(self):
        self.assertEqual(rendimiento_ci.main([]), 2)
        self.assertEqual(rendimiento_ci.main(["otra"]), 2)


if __name__ == "__main__":
    unittest.main()
