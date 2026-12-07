"""Pruebas del script del informe y del comentario del CI (spec 016, tarea T011).

Ejecución: python -m unittest discover -s .github/scripts/tests -v
"""

import json
import os
import sys
import tempfile
import unittest
import unittest.mock
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import informe_ci  # noqa: E402

JUNIT = """<?xml version="1.0" encoding="UTF-8"?>
<testsuites>
  <testsuite name="raiz" tests="9" assertions="20" errors="1" failures="2" skipped="1" time="1.234">
    <testsuite name="Unit" tests="3" failures="0" errors="0" skipped="0" time="0.1"/>
  </testsuite>
</testsuites>
"""

CLOVER = """<?xml version="1.0" encoding="UTF-8"?>
<coverage generated="1">
  <project timestamp="1">
    <file name="/repo/app/A.php"><metrics statements="10" coveredstatements="5"/></file>
    <metrics files="2" statements="40" coveredstatements="33" elements="50" coveredelements="40"/>
  </project>
</coverage>
"""

QG_OK = {
    "projectStatus": {
        "status": "OK",
        "conditions": [
            {"status": "OK", "metricKey": "coverage", "comparator": "LT",
             "errorThreshold": "80", "actualValue": "92.5"},
        ],
    }
}

QG_ERROR = {
    "projectStatus": {
        "status": "ERROR",
        "conditions": [
            {"status": "ERROR", "metricKey": "coverage", "comparator": "LT",
             "errorThreshold": "80", "actualValue": "41.0"},
            {"status": "OK", "metricKey": "software_quality_security_rating",
             "comparator": "GT", "errorThreshold": "1", "actualValue": "1"},
        ],
    }
}

PASOS_OK = {"composer": "success", "pint": "success", "larastan": "success",
            "pest": "success", "sonar_preparar": "success", "sonar": "success",
            "entorno": "success", "carga": "success", "metricas": "success"}

RENDIMIENTO_OK = {
    "estado": "ok",
    "motivo": None,
    "ventana": {"inicio": 1000.0, "fin": 1071.4, "duracion_s": 71.4, "usuarios": 10},
    "metricas": {"peticiones": 3912, "errores": 0, "tasa_errores_pct": 0.0,
                 "peticiones_por_segundo": 54.8, "latencia_p95_ms": 182.4, "memoria_p95_mib": 6.1},
    "k6": {"peticiones": 3912, "latencia_p95_ms": 175.0, "fallidas_pct": 0.0, "duracion_s": 60.0},
    "diferencia_recuento_pct": 0.0,
    "captura": "coverage/rendimiento/panel-rendimiento.png",
}


class LeerInformesDePest(unittest.TestCase):
    def setUp(self):
        self.dir = tempfile.TemporaryDirectory()
        self.base = Path(self.dir.name)

    def tearDown(self):
        self.dir.cleanup()

    def test_resume_el_junit_con_la_suite_raiz(self):
        ruta = self.base / "junit.xml"
        ruta.write_text(JUNIT, encoding="utf-8")

        resumen = informe_ci.resumen_junit(ruta)

        self.assertEqual(resumen, {"total": 9, "pasan": 5, "fallan": 3, "omitidos": 1,
                                   "tiempo": 1.234})

    def test_junit_inexistente_devuelve_none(self):
        self.assertIsNone(informe_ci.resumen_junit(self.base / "no-existe.xml"))

    def test_junit_corrupto_devuelve_none(self):
        ruta = self.base / "junit.xml"
        ruta.write_text("<testsuites", encoding="utf-8")

        self.assertIsNone(informe_ci.resumen_junit(ruta))

    def test_calcula_la_cobertura_de_lineas_del_proyecto(self):
        ruta = self.base / "clover.xml"
        ruta.write_text(CLOVER, encoding="utf-8")

        self.assertEqual(informe_ci.cobertura_clover(ruta), 82.5)

    def test_clover_sin_sentencias_es_cobertura_total(self):
        ruta = self.base / "clover.xml"
        ruta.write_text('<coverage><project><metrics statements="0" coveredstatements="0"/>'
                        '</project></coverage>', encoding="utf-8")

        self.assertEqual(informe_ci.cobertura_clover(ruta), 100.0)

    def test_clover_inexistente_devuelve_none(self):
        self.assertIsNone(informe_ci.cobertura_clover(self.base / "no-existe.xml"))


class EstadosDeLosPasos(unittest.TestCase):
    def test_traduce_cada_resultado(self):
        self.assertEqual(informe_ci.texto_paso("success"), "✅ correcto")
        self.assertEqual(informe_ci.texto_paso("failure"), "❌ falla")
        self.assertEqual(informe_ci.texto_paso("skipped"), "⏭️ no se ejecutó")
        self.assertEqual(informe_ci.texto_paso("cancelled"), "⚪ cancelado")
        self.assertEqual(informe_ci.texto_paso(""), "⏭️ no se ejecutó")

    def test_la_cadena_es_correcta_solo_si_todos_los_pasos_lo_son(self):
        self.assertTrue(informe_ci.cadena_correcta(PASOS_OK))
        self.assertFalse(informe_ci.cadena_correcta({**PASOS_OK, "pint": "failure"}))
        self.assertFalse(informe_ci.cadena_correcta({**PASOS_OK, "sonar": "skipped"}))

    def test_el_paso_del_quality_gate_refleja_la_preparacion_si_esta_fallo(self):
        pasos = {**PASOS_OK, "sonar_preparar": "failure", "sonar": "skipped"}

        self.assertEqual(informe_ci.resultado_quality_gate(pasos), "failure")
        self.assertEqual(informe_ci.resultado_quality_gate(PASOS_OK), "success")


class Comentario(unittest.TestCase):
    def datos(self, **cambios):
        datos = {
            "pasos": PASOS_OK,
            "tests": {"total": 9, "pasan": 9, "fallan": 0, "omitidos": 0, "tiempo": 1.0},
            "cobertura": 92.54,
            "quality_gate": QG_OK,
            "sha": "abcdef1234567890",
            "url_ejecucion": "https://github.com/o/r/actions/runs/1",
        }
        datos.update(cambios)
        return datos

    def test_empieza_por_la_marca_y_resume_todo(self):
        cuerpo = informe_ci.construir_comentario(self.datos())

        self.assertTrue(cuerpo.startswith(informe_ci.MARCA))
        self.assertIn("Cadena de calidad: correcta", cuerpo)
        self.assertIn("9 pasan, 0 fallan, 0 omitidos (de 9)", cuerpo)
        self.assertIn("92.5 %", cuerpo)
        self.assertIn("✅ aprobado (OK)", cuerpo)
        self.assertIn(informe_ci.MARCADOR_ENLACE, cuerpo)
        self.assertIn("https://github.com/o/r/actions/runs/1", cuerpo)
        self.assertIn("abcdef1", cuerpo)

    def test_con_quality_gate_en_rojo_muestra_el_fallo_y_las_condiciones(self):
        pasos = {**PASOS_OK, "sonar": "failure"}

        cuerpo = informe_ci.construir_comentario(self.datos(pasos=pasos, quality_gate=QG_ERROR))

        self.assertIn("Cadena de calidad: con fallos", cuerpo)
        self.assertIn("❌ no aprobado (ERROR)", cuerpo)
        self.assertIn("| Cobertura | < 80 | 41.0 | ❌ |", cuerpo)
        self.assertIn("| Seguridad (calificación) | > 1 | 1 | ✅ |", cuerpo)

    def test_sin_datos_lo_dice_en_lugar_de_romperse(self):
        pasos = {**PASOS_OK, "composer": "failure", "pint": "skipped", "larastan": "skipped",
                 "pest": "skipped", "sonar_preparar": "skipped", "sonar": "skipped"}

        cuerpo = informe_ci.construir_comentario(
            self.datos(pasos=pasos, tests=None, cobertura=None, quality_gate=None))

        self.assertIn("**Tests:** sin datos", cuerpo)
        self.assertIn("**Cobertura de líneas:** sin datos", cuerpo)
        self.assertIn("⚪ sin datos", cuerpo)
        self.assertIn("| Dependencias (Composer) | ❌ falla |", cuerpo)

    def test_sustituye_el_enlace_al_artefacto(self):
        cuerpo = f"x {informe_ci.MARCADOR_ENLACE} y"

        con_enlace = informe_ci.sustituir_enlace(cuerpo, "https://a/1")
        sin_enlace = informe_ci.sustituir_enlace(cuerpo, "")

        self.assertEqual(con_enlace,
                         "x 📄 [Informe completo (artefacto de la ejecución)](https://a/1) · y")
        self.assertNotIn(informe_ci.MARCADOR_ENLACE, sin_enlace)
        self.assertIn("no se pudo adjuntar", sin_enlace)


class FakeGitHub:
    """Imita la API REST de comentarios de GitHub en memoria."""

    def __init__(self, comentarios):
        self.comentarios = comentarios
        self.llamadas = []

    def __call__(self, metodo, url, token, cuerpo=None):
        self.llamadas.append((metodo, url, cuerpo))
        if metodo == "GET":
            pagina = url.rsplit("&page=", 1)[1]
            return self.comentarios if pagina == "1" else []
        return {"id": 99}


class PublicarComentario(unittest.TestCase):
    def test_crea_el_comentario_si_no_existe(self):
        github = FakeGitHub([{"id": 1, "body": "otro comentario"}])

        accion = informe_ci.publicar_comentario("https://api", "o/r", 7, "cuerpo", "t", github)

        self.assertEqual(accion, "creado")
        self.assertEqual(github.llamadas[-1],
                         ("POST", "https://api/repos/o/r/issues/7/comments", {"body": "cuerpo"}))

    def test_edita_el_comentario_existente_con_la_marca(self):
        github = FakeGitHub([{"id": 1, "body": "otro"},
                             {"id": 5, "body": f"{informe_ci.MARCA}\nviejo"}])

        accion = informe_ci.publicar_comentario("https://api", "o/r", 7, "nuevo", "t", github)

        self.assertEqual(accion, "actualizado")
        self.assertEqual(github.llamadas[-1],
                         ("PATCH", "https://api/repos/o/r/issues/comments/5", {"body": "nuevo"}))

    def test_lee_el_numero_del_pr_del_evento(self):
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as evento:
            json.dump({"pull_request": {"number": 42}}, evento)
        try:
            self.assertEqual(informe_ci.numero_pr(evento.name), 42)
        finally:
            os.unlink(evento.name)


class Rendimiento(unittest.TestCase):
    """Sección de rendimiento del comentario (spec 011, contracts/comentario-rendimiento.md)."""

    def datos(self, **cambios):
        return {"pasos": PASOS_OK, "tests": None, "cobertura": None, "quality_gate": QG_OK,
                "sha": "abcdef1", "url_ejecucion": "https://x/1", "rendimiento": RENDIMIENTO_OK,
                **cambios}

    def test_la_fila_de_rendimiento_toma_el_peor_de_sus_pasos(self):
        def peor(entorno, carga, metricas):
            return informe_ci.resultado_rendimiento({"entorno": entorno, "carga": carga, "metricas": metricas})

        self.assertEqual(peor("success", "success", "success"), "success")
        self.assertEqual(peor("success", "failure", "skipped"), "failure")
        self.assertEqual(peor("success", "success", "cancelled"), "cancelled")
        self.assertEqual(peor("", "", ""), "skipped")

    def test_la_cadena_no_es_correcta_si_falla_el_rendimiento(self):
        self.assertFalse(informe_ci.cadena_correcta({**PASOS_OK, "metricas": "failure"}))
        self.assertFalse(informe_ci.cadena_correcta({**PASOS_OK, "entorno": "skipped"}))

    def test_muestra_la_fila_y_las_cuatro_metricas(self):
        cuerpo = informe_ci.construir_comentario(self.datos())

        self.assertIn("| Rendimiento (entorno, carga y métricas) | ✅ correcto |", cuerpo)
        self.assertIn("### Rendimiento (carga de 60 s con 10 usuarios)", cuerpo)
        self.assertIn("| Latencia p95 | 182 ms |", cuerpo)
        self.assertIn("| Tasa de errores (5xx) | 0.00 % (0 de 3912) |", cuerpo)
        self.assertIn("| Peticiones por segundo | 54.8 |", cuerpo)
        self.assertIn("| Memoria por petición (p95) | 6.1 MiB |", cuerpo)
        self.assertIn("Peticiones contadas por la app: 3912 de 3912 enviadas (diferencia 0.0 %).", cuerpo)
        self.assertIn(f"🖼️ [Captura del panel de Grafana]({informe_ci.MARCADOR_CAPTURA})", cuerpo)
        self.assertTrue(cuerpo.startswith(informe_ci.MARCA))

    def test_sin_resultado_dice_por_que_no_se_midio(self):
        pasos = {**PASOS_OK, "entorno": "failure", "carga": "skipped", "metricas": "skipped"}

        cuerpo = informe_ci.construir_comentario(self.datos(pasos=pasos, rendimiento=None))

        self.assertIn("| Rendimiento (entorno, carga y métricas) | ❌ falla |", cuerpo)
        self.assertIn("### Rendimiento\n\n⚠️ No se midió: el entorno temporal no arrancó", cuerpo)
        self.assertNotIn(informe_ci.MARCADOR_CAPTURA, cuerpo)

    def test_el_motivo_sigue_el_primer_paso_que_no_salio_bien(self):
        def motivo(**pasos):
            return informe_ci.motivo_sin_medicion({**PASOS_OK, **pasos})

        self.assertEqual(motivo(entorno="skipped", carga="skipped", metricas="skipped"),
                         "el entorno temporal no se levantó")
        self.assertEqual(motivo(carga="failure", metricas="skipped"), "la prueba de carga falló")
        self.assertEqual(motivo(metricas="failure"), "no se pudieron recoger las métricas")
        self.assertEqual(motivo(carga="cancelled"), "la ejecución se canceló")

    def test_con_error_muestra_lo_que_haya_y_el_motivo(self):
        rendimiento = {**RENDIMIENTO_OK, "estado": "error", "motivo": "no se pudo generar la captura",
                       "captura": None,
                       "metricas": {**RENDIMIENTO_OK["metricas"], "memoria_p95_mib": None}}

        cuerpo = informe_ci.construir_comentario(self.datos(rendimiento=rendimiento))

        self.assertIn("| Latencia p95 | 182 ms |", cuerpo)
        self.assertIn("| Memoria por petición (p95) | - |", cuerpo)
        self.assertIn("⚠️ no se pudo generar la captura", cuerpo)
        self.assertIn("⚠️ La captura del panel no está disponible.", cuerpo)
        self.assertNotIn(informe_ci.MARCADOR_CAPTURA, cuerpo)

    def test_sin_resumen_de_k6_no_compara_el_recuento(self):
        cuerpo = informe_ci.construir_comentario(
            self.datos(rendimiento={**RENDIMIENTO_OK, "k6": None, "diferencia_recuento_pct": None}))

        # Sin la duración de k6, la de la ventana (que incluye el arranque del contenedor).
        self.assertIn("### Rendimiento (carga de 71 s con 10 usuarios)", cuerpo)
        self.assertIn("Peticiones contadas por la app: 3912 (sin el resumen de k6 para comparar).", cuerpo)

    def test_sustituye_el_enlace_a_la_captura(self):
        cuerpo = f"🖼️ [Captura del panel de Grafana]({informe_ci.MARCADOR_CAPTURA})"

        self.assertEqual(informe_ci.sustituir_captura(cuerpo, "https://a/2"),
                         "🖼️ [Captura del panel de Grafana](https://a/2)")
        self.assertEqual(informe_ci.sustituir_captura(cuerpo, ""), "⚠️ La captura del panel no está disponible.")

    def test_el_resumen_de_la_ejecucion_incluye_la_seccion(self):
        resumen = informe_ci.construir_resumen(self.datos(), None, None)

        self.assertIn("### Rendimiento (carga de 60 s con 10 usuarios)", resumen)
        self.assertIn("| Latencia p95 | 182 ms |", resumen)
        self.assertNotIn(informe_ci.MARCADOR_CAPTURA, resumen)
        self.assertIn("panel-rendimiento", resumen)

    def test_lee_el_resultado_de_la_medicion(self):
        with tempfile.TemporaryDirectory() as directorio:
            ruta = Path(directorio) / "rendimiento.json"
            ruta.write_text(json.dumps(RENDIMIENTO_OK), encoding="utf-8")

            self.assertEqual(informe_ci.leer_rendimiento(ruta), RENDIMIENTO_OK)
            self.assertIsNone(informe_ci.leer_rendimiento(Path(directorio) / "no-existe.json"))


class GenerarConRendimiento(unittest.TestCase):
    def test_generar_lee_los_pasos_y_el_resultado_de_rendimiento(self):
        anterior = Path.cwd()
        with tempfile.TemporaryDirectory() as directorio:
            os.chdir(directorio)
            try:
                Path("coverage/informe").mkdir(parents=True)
                Path("coverage/informe/rendimiento.json").write_text(json.dumps(RENDIMIENTO_OK),
                                                                      encoding="utf-8")
                entorno = {f"PASO_{clave.upper()}": valor for clave, valor in PASOS_OK.items()}
                entorno["SONAR_HOST_URL"] = ""
                with unittest.mock.patch.dict(os.environ, entorno):
                    self.assertEqual(informe_ci.generar(), 0)
                comentario = Path("coverage/informe/comentario.md").read_text(encoding="utf-8")
            finally:
                os.chdir(anterior)

        self.assertIn("| Rendimiento (entorno, carga y métricas) | ✅ correcto |", comentario)
        self.assertIn("| Peticiones por segundo | 54.8 |", comentario)


if __name__ == "__main__":
    unittest.main()
