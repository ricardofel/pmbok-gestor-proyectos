// Prueba de carga corta (spec 011, research R6; contracts/carga-y-medicion.md).
//
// Cada usuario virtual inicia sesión en su primera iteración y después recorre las páginas
// principales con 1 s de pausa. No hay umbrales de rendimiento (P-13): solo uno que exige que
// todos los inicios de sesión salgan bien, porque sin sesión la carga no mide nada.
//
// Lo lanza .github/scripts/prueba-carga.sh (igual en local y en CI). No usa bibliotecas
// remotas: la carga no depende de internet.

import http from 'k6/http';
import exec from 'k6/execution';
import { check, sleep } from 'k6';
import { parseHTML } from 'k6/html';

const BASE = __ENV.CARGA_URL || 'http://app:8080';
const USUARIOS = parseInt(__ENV.CARGA_USUARIOS || '10', 10);
const DURACION = __ENV.CARGA_DURACION || '60s';
const CORREO = __ENV.CARGA_CORREO || 'carga@pmbok.test';
const CLAVE = __ENV.CARGA_CLAVE || 'carga-local-2026';
const RESUMEN = __ENV.CARGA_RESUMEN || '/resultados/k6-resumen.json';

const PAUSA_S = 1;
const ID_DE_PROYECTO = /\/proyectos\/([a-f0-9]{24})(?:["?#/]|$)/;
// k6 no trae el objeto URL del navegador: la ruta final se comprueba con una expresión regular.
const TERMINA_EN_INICIO = /^https?:\/\/[^/]+\/inicio(?:[?#]|$)/;

export const options = {
  scenarios: {
    recorrido: { executor: 'constant-vus', vus: USUARIOS, duration: DURACION },
  },
  // La sesión dura todo el escenario: sin esto, k6 vacía las cookies en cada iteración.
  noCookiesReset: true,
  thresholds: {
    'checks{paso:inicio_sesion}': ['rate==1'],
  },
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)'],
};

// Estado de cada usuario virtual: cada uno tiene su propio intérprete.
let sesionIniciada = false;
let proyectos = [];

function iniciarSesion() {
  const etiquetas = { tags: { paso: 'inicio_sesion' } };
  const formulario = http.get(`${BASE}/iniciar-sesion`, etiquetas);
  const token = parseHTML(formulario.body).find('input[name="_token"]').attr('value');

  const respuesta = http.post(
    `${BASE}/iniciar-sesion`,
    { _token: token, correo: CORREO, password: CLAVE },
    etiquetas,
  );

  const correcto = check(
    respuesta,
    { 'inicia sesión y llega a /inicio': (r) => r.status === 200 && TERMINA_EN_INICIO.test(r.url) },
    { paso: 'inicio_sesion' },
  );

  if (!correcto) {
    exec.test.abort(`No se pudo iniciar sesión como ${CORREO} (código ${respuesta.status}).`);
  }
}

function visitar(ruta, nombre) {
  const respuesta = http.get(`${BASE}${ruta}`, { tags: { name: nombre } });
  check(
    respuesta,
    { 'responde 200 sin volver al inicio de sesión': (r) => r.status === 200 && !r.url.includes('/iniciar-sesion') },
    { paso: 'recorrido' },
  );

  return respuesta;
}

function idsDeProyectos(respuesta) {
  const ids = new Set();
  parseHTML(respuesta.body).find('a[href*="/proyectos/"]').each((_, enlace) => {
    const coincidencia = ID_DE_PROYECTO.exec(enlace.attributes().href.value);
    if (coincidencia) {
      ids.add(coincidencia[1]);
    }
  });

  return [...ids];
}

export default function () {
  if (!sesionIniciada) {
    iniciarSesion();
    sesionIniciada = true;
  }

  visitar('/inicio', '/inicio');
  const lista = visitar('/proyectos', '/proyectos');
  if (proyectos.length === 0) {
    proyectos = idsDeProyectos(lista);
  }

  if (proyectos.length > 0) {
    const id = proyectos[exec.vu.iterationInScenario % proyectos.length];
    visitar(`/proyectos/${id}`, '/proyectos/{proyecto}');
    visitar(`/proyectos/${id}/cmi`, '/proyectos/{proyecto}/cmi');
  }

  visitar('/cmi', '/cmi');
  visitar('/estado', '/estado');

  sleep(PAUSA_S);
}

function valor(metricas, nombre, campo) {
  const metrica = metricas[nombre];

  return metrica && metrica.values[campo] !== undefined ? metrica.values[campo] : null;
}

export function handleSummary(datos) {
  const peticiones = valor(datos.metrics, 'http_reqs', 'count');
  const p95 = valor(datos.metrics, 'http_req_duration', 'p(95)');
  const fallidas = valor(datos.metrics, 'http_req_failed', 'rate');

  const linea = [
    `k6: ${peticiones ?? 0} peticiones`,
    `p95 ${p95 === null ? '-' : p95.toFixed(1)} ms`,
    `fallidas ${fallidas === null ? '-' : (fallidas * 100).toFixed(2)} %`,
  ].join(' · ');

  return {
    [RESUMEN]: JSON.stringify(datos, null, 2),
    stdout: `${linea}\n`,
  };
}
