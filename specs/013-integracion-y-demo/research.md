# Investigación (fase 0): spec 013

## 1. Vaciar la base de MongoDB para reiniciar la demo

- **Decisión**: `demo:reiniciar` ejecuta `migrate:fresh --seed --seeder=DemoSeeder` sobre la conexión `mongodb`.
- **Razón**: según la documentación de `mongodb/laravel-mongodb` consultada con Context7, `dropAllTables()` del Schema Builder borra la base entera (`$db->drop()`). Es la operación que usa `migrate:fresh` antes de volver a migrar, así que con ella se recrean las colecciones y los índices de las migraciones. El paquete avisa de que, con Queryable Encryption, borraría también el almacén de claves si vive en la misma base; el proyecto no usa Queryable Encryption.
- **Alternativas**: borrar colección por colección (es frágil: hay que mantener la lista al día cuando otra spec añada una) o restaurar un volcado `mongodump` (añade una herramienta y un archivo binario al repositorio).

## 2. Llevar cada proyecto a su fase

- **Decisión**: el seeder crea cada proyecto en Inicio y lo hace avanzar con los mismos Services que usa la aplicación: acta, aprobación, paso de fase y líneas base. Actúa en nombre del gerente y del Aprobador de ese proyecto.
- **Razón**: así la auditoría, el historial de fases y las versiones de línea base son reales (principio III, FR-004). Además, si otra spec cambia las reglas de una fase, el seeder falla y se nota (caso límite de la spec).
- **Alternativas**: insertar documentos ya en su fase. Es más rápido, pero deja proyectos sin auditoría ni aprobaciones, que no cumplirían las reglas de la propia aplicación.

## 3. Datos reproducibles

- **Decisión**: los nombres, fechas y montos son fijos y vienen de listas escritas en el seeder. Las fechas se calculan desde la fecha del reinicio para que el EVM tenga sentido el día de la demo. Si se usa Faker, es con semilla fija.
- **Razón**: la demo y los tests necesitan el mismo resultado en cada reinicio (FR-005, idempotencia).
- **Alternativas**: datos aleatorios, descartados porque cambiarían los semáforos de un reinicio a otro.

## 4. Estados de salud

- **Decisión**: el estado de salud lo calcula el Servicio de indicadores de 009 a partir de los datos (valor ganado, plazos y riesgos), no se fija a mano. El seeder elige costos y avances para que salgan Inicio y Planificación en verde, Ejecución en amarillo, Seguimiento y control en rojo y Cierre en verde.
- **Razón**: un semáforo forzado a mano no coincidiría con el CMI que se enseña en el paso 6. Los umbrales concretos se ajustan cuando 009 esté fusionada.
- **Alternativas**: un campo «salud» editable, que no existe en el modelo (`Semaforo` es un valor calculado).

## 5. Contraseña de demostración

- **Decisión**: todos los usuarios de la demo comparten una contraseña ficticia documentada en el README (respuesta de la sesión de aclaraciones). Se guarda con el hash de Laravel, como cualquier otra.
- **Razón**: `P§9.4` pide usuarios de prueba documentados; los datos son ficticios y solo existen al sembrar la demo.
- **Alternativas**: contraseñas generadas al instalar, descartadas por el usuario.

## 6. Correos de los usuarios

- **Decisión**: dominio reservado `example.com` (RFC 2606), por ejemplo `superadmin@example.com`.
- **Razón**: no puede llegar a buzones reales; además, en la demo el correo va a Mailpit (DE-15).

## 7. Dónde corre el test del recorrido

- **Decisión**: es un test Pest de Feature dentro de la suite normal, contra la base de MongoDB del CI. Recorre las rutas HTTP con `actingAs`, igual que un usuario: el gerente propone y el Aprobador aprueba.
- **Razón**: así entra en el check de tests de la spec 016 sin añadir un job nuevo (FR-007).
- **Alternativas**: pruebas de navegador (Pest Browser o Dusk), que añaden dependencias y un navegador al CI sin aportar a los criterios.
