# Research: Modelo de datos de las fases (spec 020)

## R1. Importes como número de coma flotante, redondeados al mostrar

- **Decisión**: los importes (`monto`, `costo`, `presupuesto_preliminar`, `bac`, `pv`, `ev`, `ac`) se guardan como `double` de MongoDB. Los cálculos de `CorteValorGanado` devuelven el valor sin redondear y cada pantalla redondea a 2 decimales.
- **Por qué**: los importes de un proyecto académico son pequeños y los índices son cocientes, así que el error de coma flotante no se ve con 2 decimales. Las pruebas comparan con un margen (`toEqualWithDelta`).
- **Alternativas**: `Decimal128` de MongoDB, que es exacto pero necesita conversión propia en Eloquent y complica las sumas. Céntimos como enteros, que obliga a convertir en cada formulario y en cada pantalla.

## R2. Fechas: de MongoDB en las colecciones, texto en lo embebido

- **Decisión**:
  - En las colecciones propias, las fechas usan los casts `date` y `datetime` y se guardan como fechas de MongoDB. Así se puede filtrar por rango, por ejemplo el costo real hasta una fecha de corte.
  - Las de solo día (cast `date`) se guardan al empezar el día en la zona de la aplicación (`America/Guayaquil`), porque el cast las lee en esa zona. Se asignan como texto `AAAA-MM-DD` o como `CarbonImmutable::today()`. Una medianoche UTC se leería como el día anterior.
  - Dentro de un documento embebido (acta, cronograma de una línea base, evidencias) van como texto: `AAAA-MM-DD` si es solo el día, ISO 8601 UTC si lleva hora.
- **Por qué**: Eloquent solo convierte los campos de primer nivel. Las fechas embebidas como texto siguen la decisión R1 de la 003, que ya funciona en `proyectos.fases`.
- **Alternativas**: todo como fecha de MongoDB, lo que obliga a convertir a mano cada fecha embebida.

## R3. Escalas y estados (P-14)

- **Decisión**:
  - **Poder e interés:** bajo o alto, que son los cuatro cuadrantes de la matriz clásica.
  - **Probabilidad e impacto:** de 1 a 5. La severidad es su producto y el nivel es:
    - **baja**, de 1 a 4;
    - **media**, de 5 a 12;
    - **alta**, de 15 a 25. Con escalas de 1 a 5 el producto nunca vale 13 ni 14.
  - **Estados:**
    - tareas: por hacer, en curso y hecha (las columnas del Kanban);
    - riesgos: abierto o cerrado;
    - incidentes: abierto o resuelto;
    - entregables: pendiente, presentado, aceptado o rechazado;
    - solicitudes de cambio: propuesta, aprobada o rechazada.
- **Por qué**: son las escalas más comunes en la guía del PMBOK y en la matriz de probabilidad e impacto de 5 × 5. Lo «alto» de la 010 («riesgos altos abiertos») queda definido aquí, una sola vez.
- **Alternativas**: escalas de 3 niveles (bajo, medio y alto), que dejan la matriz de poder e interés sin los cuadrantes clásicos. Estados intermedios como «mitigado» o «en revisión», que no salen en la demo.

## R4. El sponsor es un interesado

- **Decisión**: el acta no tiene un campo «sponsor». El sponsor es el interesado con rol «Sponsor», y la aprobación del acta la registra un Aprobador del proyecto (CU-14), con fecha y comentario en `acta.aprobacion`.
- **Por qué**: `prompt.md` §3 pide el sponsor en el acta, pero la clase `ActaConstitucion` del JSON no lo tiene y la de `Interesado` sí tiene rol. Así se cumple el enunciado sin cambiar la arquitectura.
- **Alternativas**: añadir `sponsor` al acta, que obligaría a cambiar `docs/arquitectura.json` y regenerar el diagrama de clases.

## R5. El corte de valor ganado guarda también el BAC

- **Decisión**: `CorteValorGanado` guarda, además de `pv`, `ev` y `ac`, el `bac` de la línea base de costo vigente en la fecha del corte. El EAC es BAC ÷ CPI, que supone que el rendimiento del costo sigue igual.
- **Por qué**: las operaciones `eac()`, `etc()` y `vac()` del JSON necesitan el BAC. Si se leyera de la línea base vigente al consultar, un cambio aprobado después alteraría los cortes antiguos y la tendencia.
- **Alternativas**: pasar el BAC como parámetro (cada llamada tendría que buscarlo). Otras fórmulas del EAC (AC + (BAC − EV), o con el SPI), que pueden añadirse en la 007 si hace falta.

## R6. Identificadores y adjuntos en lo embebido

- **Decisión**:
  - Cada interesado lleva un `id` (UUID) para poder editarlo o quitarlo.
  - Las evidencias de conformidad guardan `adjunto` como texto (una ruta o un nombre) o `null`. Subir el archivo es de la spec que lo use.
- **Por qué**: editar listas embebidas por posición se rompe si dos personas editan a la vez. El adjunto no sale en la demo.
- **Alternativas**: colección propia de interesados, en contra de ADR-002.

## R7. Sin servicios, pantallas ni permisos

- **Decisión**: la 020 solo crea modelos, enumerados, la migración con los índices y las fábricas. Los únicos cálculos son los que el JSON pone como operaciones de las propias clases: `severidad()`, los índices del corte y la versión vigente.
- **Por qué**: las reglas de cada fase (quién puede proponer, aprobar o registrar) son de su spec. Así la 020 cabe en una hora y no bloquea a nadie.
- **Alternativas**: crear también los servicios vacíos, que sería código sin uso (YAGNI).
