#!/bin/sh
# Prepara el código montado en el contenedor para que `docker compose up -d` baste en un
# clon limpio: crea .env desde .env.example, instala las dependencias si faltan o si
# composer.lock cambió, y genera la clave de la aplicación.
set -e

APP_DIR="${APP_BASE_DIR:-/var/www/html}"
cd "$APP_DIR"

if [ ! -f artisan ]; then
    echo "preparar-laravel: no hay un proyecto Laravel en $APP_DIR; no se prepara nada." >&2
    exit 0
fi

if [ ! -f .env ]; then
    cp .env.example .env
    echo "preparar-laravel: .env creado a partir de .env.example."
fi

if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/composer/installed.json ]; then
    echo "preparar-laravel: instalando las dependencias de Composer..."
    composer install --no-interaction --no-progress --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi
