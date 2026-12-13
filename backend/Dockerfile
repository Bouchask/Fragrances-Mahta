FROM dunglas/frankenphp:1-php8.4-bookworm AS php-base

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql zip

WORKDIR /app

FROM php-base AS backend-build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . ./
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --no-interaction --optimize

FROM php-base AS runtime

WORKDIR /app

COPY --from=backend-build --chown=www-data:www-data /app /app
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

ENV APP_NAME="Mahta Shop" \
    PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=pgsql \
    LOG_CHANNEL=stderr \
    CACHE_STORE=array \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    QUEUE_CONNECTION=sync \
    LARAVEL_STORAGE_PATH=/tmp/storage \
    VIEW_COMPILED_PATH=/tmp/views \
    APP_SERVICES_CACHE=/tmp/services.php \
    APP_PACKAGES_CACHE=/tmp/packages.php \
    APP_CONFIG_CACHE=/tmp/config.php \
    APP_ROUTES_CACHE=/tmp/routes.php \
    APP_EVENTS_CACHE=/tmp/events.php

RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && mkdir -p \
        /tmp/storage/framework/cache/data \
        /tmp/storage/framework/sessions \
        /tmp/storage/framework/views \
        /tmp/storage/logs \
        /tmp/views \
    && chown -R www-data:www-data \
        /config/caddy \
        /data/caddy \
        /tmp/storage \
        /tmp/views \
        /app/bootstrap/cache

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
