"""Pruebas del script del informe y del comentario del CI (spec 016, tarea T011).

Ejecución: python -m unittest discover -s .github/scripts/tests -v
"""

import json
import os
import sys
import tempfile
import unittest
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
            "pest": "success", "sonar_preparar": "success", "sonar": "success"}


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


if __name__ == "__main__":
    unittest.main()
