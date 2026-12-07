#!/bin/sh
# Prepara el código montado en el contenedor para que `docker compose up -d` baste en un
# clon limpio: crea .env desde .env.example, instala las dependencias si faltan o si
# composer.lock cambió, genera la clave de la aplicación y aplica las migraciones.
set -e

APP_DIR="${APP_BASE_DIR:-/var/www/html}"
cd "$APP_DIR"

if [ ! -f artisan ]; then
    echo "preparar-laravel: no hay un proyecto Laravel en $APP_DIR; no se prepara nada." >&2
    exit 0
fi

if [ ! -w . ] || [ ! -w storage ]; then
    echo "preparar-laravel: el usuario del contenedor (UID $(id -u)) no puede escribir en el código montado." >&2
    echo "preparar-laravel: en Linux, copia .env.example a .env, pon tu UID y GID en USER_ID y GROUP_ID" >&2
    echo "preparar-laravel: (id -u, id -g) y vuelve a arrancar con: docker compose up -d --build" >&2
    exit 1
fi

if [ ! -f .env ]; then
    cp .env.example .env
    echo "preparar-laravel: .env creado a partir de .env.example."
fi

if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/composer/installed.json ]; then
    echo "preparar-laravel: instalando las dependencias de Composer..."
    if ! composer install --no-interaction --no-progress --prefer-dist; then
        echo "preparar-laravel: no se pudieron instalar las dependencias. El primer arranque necesita internet." >&2
        exit 1
    fi
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

# Colecciones e índices de MongoDB (spec 002, research R6). Si no hay nada pendiente, no hace nada.
if ! php artisan migrate --force --no-interaction; then
    echo "preparar-laravel: no se pudieron aplicar las migraciones. ¿Está MongoDB en marcha?" >&2
    exit 1
fi
