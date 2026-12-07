# Guía rápida: validar la base visual (spec 017)

## 1. Compilar los recursos (en el equipo, con Node)

```bash
npm ci
npm run build          # deja CSS, JS y fuentes en public/build
```

Después de `npm ci` no hace falta internet: la fuente y el polyfill vienen de `node_modules`.

## 2. Levantar la app

```bash
docker compose up -d
```

## 3. Comprobar a mano

| Qué | Dónde | Qué se espera |
|---|---|---|
| Página de muestra | <http://localhost:8000/muestra> (solo con `APP_ENV=local`) | Todos los componentes con datos de ejemplo; el diálogo se abre, Cancelar tiene el foco y Escape lo cierra |
| Inicio de sesión | <http://localhost:8000/login> | Layout, campos con etiqueta, botón Entrar |
| 404 | <http://localhost:8000/no-existe> | Página 404 del tema con enlace al inicio |
| Estado | <http://localhost:8000/estado> | La página de la 001 con el tema |
| Sin internet | Desconecta la red y recarga | Se ve igual; la pestaña Red no muestra peticiones a otros dominios |
| Teclado | Tab desde el principio | Primero «Saltar al contenido»; el foco siempre se ve |

## 4. Pruebas y calidad

```bash
docker compose exec app vendor/bin/pest
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
```

Las pruebas no necesitan `npm run build`: usan un servidor de Vite simulado (`tests/fixtures/vite.hot`).
