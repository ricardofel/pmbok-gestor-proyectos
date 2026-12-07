# Guía de validación: Usuarios, roles, aislamiento y auditoría

Escenarios para comprobar a mano la spec 002. Requisitos: el entorno de la spec 001 en marcha (`docker compose up -d`). Rutas y permisos en [contracts/rutas-y-permisos.md](contracts/rutas-y-permisos.md).

## 1. Primer Superadmin (historia 3, escenario 7)

```bash
docker compose exec app php artisan usuarios:crear-superadmin
```

Pide nombre, correo y contraseña (dos veces). **Esperado**: «Superadmin creado» y, en la bitácora (escenario 6), un registro `alta` hecho por «Sistema».

## 2. Iniciar y cerrar sesión (historia 1)

1. Abre <http://localhost:8000>: lleva a «Iniciar sesión».
2. Entra con el Superadmin. **Esperado**: pantalla de inicio con tu nombre y los accesos «Usuarios» y «Bitácora».
3. Cierra sesión y abre <http://localhost:8000/usuarios>. **Esperado**: vuelve a «Iniciar sesión».
4. Prueba una contraseña incorrecta y un correo que no existe. **Esperado**: el mismo mensaje genérico en los dos casos. Al sexto intento seguido, un mensaje que pide esperar.

## 3. Alta de un usuario y su primera contraseña (historias 3 y 4)

1. Como Superadmin, en «Usuarios» → «Dar de alta», crea a «Gerente Uno» (`gerente1@example.com`, rol Gerente de proyecto).
2. Copia el enlace del correo, que mientras no exista el simulador de la spec 015 está en el registro de la aplicación:

   ```bash
   docker compose exec app grep -o "http[^ <\"]*restablecer-contrasena[^ <\"]*" storage/logs/laravel.log | tail -1
   ```

3. Cierra sesión, abre el enlace, pon una contraseña de 8 o más caracteres y confírmala. **Esperado**: aviso de contraseña cambiada; entras con ella.
4. Vuelve a abrir el mismo enlace y repite. **Esperado**: «El enlace no es válido o ha caducado».

## 4. Cambio de rol, baja y reactivación (historia 3)

1. Como Superadmin, edita a «Gerente Uno» y quítale el rol (ninguno). Después dalo de baja y, en otra ventana, intenta entrar con él. **Esperado**: mensaje genérico de credenciales no válidas.
2. Reactívalo. **Esperado**: puede entrar.
3. Intenta darte de baja a ti mismo. **Esperado**: no hay botón para hacerlo y, si se fuerza la petición, 403.

## 5. Aislamiento entre proyectos (historia 2)

Todavía no hay pantalla para crear proyectos (spec 003). Para probar a mano, crea dos con las factorías:

```bash
docker compose exec app php artisan tinker --execute='
$a = App\Models\Usuario::where("correo", "gerente1@example.com")->first();
$b = App\Models\Usuario::factory()->gerente()->create(["correo" => "gerente2@example.com"]);
echo App\Models\Proyecto::factory()->for($a, "gerente")->create(["nombre" => "Proyecto A"])->id, PHP_EOL;
echo App\Models\Proyecto::factory()->for($b, "gerente")->create(["nombre" => "Proyecto B"])->id, PHP_EOL;'
```

Con la sesión de «Gerente Uno», abre `http://localhost:8000/proyectos/<id de A>` y `.../<id de B>`. **Esperado**: ve A; en B, 403 sin datos del proyecto. Con el Superadmin, ve los dos.

## 6. Bitácora (historia 5)

Como Superadmin, abre «Bitácora». **Esperado**: los registros de los pasos anteriores, del más reciente al más antiguo, con autor, acción, usuario afectado y valores anterior y nuevo (el cambio de rol muestra «Gerente de proyecto» como valor anterior y «Sin rol global» como nuevo). Filtra por autor y por la fecha de hoy. **Esperado**: solo los registros que cumplen los filtros. Pon una fecha final anterior a la inicial. **Esperado**: error en el filtro.

## 7. Calidad

```bash
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pest --coverage
```

**Esperado**: las tres en verde; Services y Policies al menos al 80 %.
