# Imagen de la aplicación (nodo app de docs/arquitectura.json).
# PHP 8.4 con PHP-FPM y Nginx en el mismo contenedor (P-07, ver specs/001-base-aplicacion/research.md).
FROM serversideup/php:8.4-fpm-nginx-trixie-v5.2.4

USER root

# Extensiones del proyecto: mongodb 2.x (RS-03), apcu (S-12, métricas de la spec 011)
# y pcov (cobertura de Pest).
RUN install-php-extensions mongodb-^2 apcu pcov

# En Linux, el código montado pertenece al usuario del equipo: www-data adopta su UID y GID
# para poder escribir en storage/ y bootstrap/cache. En Windows y macOS no hace falta.
ARG USER_ID=1000
ARG GROUP_ID=1000
RUN docker-php-serversideup-set-id www-data "${USER_ID}:${GROUP_ID}" \
    && docker-php-serversideup-set-file-permissions --owner "${USER_ID}:${GROUP_ID}" --service nginx \
    && mkdir -p /composer /var/www/html/vendor \
    && chown -R "${USER_ID}:${GROUP_ID}" /composer /var/www/html/vendor

# Prepara el código montado al arrancar (.env, dependencias y clave de la aplicación).
COPY --chmod=755 entrypoint.d/ /etc/entrypoint.d/

USER www-data
