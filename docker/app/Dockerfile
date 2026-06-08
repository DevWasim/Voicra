# syntax=docker/dockerfile:1.7
# ─────────────────────────────────────────────────────────────
#  Voicra — Laravel 13 (PHP 8.3-fpm) multi-stage image
#  Stages:
#    1. composer-deps  — vendor/ only, cacheable
#    2. node-build     — front-end assets via Vite
#    3. runtime        — final php-fpm image (app, horizon, scheduler)
# ─────────────────────────────────────────────────────────────

# ---------- 1) Composer dependencies ----------
FROM composer:2.7 AS composer-deps
WORKDIR /app
COPY src/composer.json src/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 \
    composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader \
        --ignore-platform-req=ext-pcntl \
        --ignore-platform-reqs

# ---------- 2) Node / Vite asset build ----------
FROM node:20-alpine AS node-build
WORKDIR /app
COPY src/package.json src/package-lock.json* ./
RUN npm ci --no-audit --no-fund --ignore-scripts || npm install --ignore-scripts
COPY src/ ./
RUN npm run build || echo "vite build skipped"

# ---------- 3) Runtime ----------
FROM php:8.4-fpm-bookworm AS runtime

ARG WWW_USER=www-data
ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

# System deps + PHP extensions
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        git curl unzip zip ca-certificates supervisor tini libfcgi-bin \
        libpng-dev libonig-dev libxml2-dev libpq-dev libzip-dev \
        libicu-dev libjpeg-dev libfreetype6-dev libwebp-dev \
        libssl-dev libcurl4-openssl-dev procps libfcgi-bin gnupg; \
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg; \
    echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main" > /etc/apt/sources.list.d/nodesource.list; \
    apt-get update; \
    apt-get install -y nodejs; \
    docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp; \
    docker-php-ext-configure intl; \
    docker-php-ext-install -j"$(nproc)" \
        pdo pdo_pgsql pgsql mbstring exif pcntl bcmath gd zip opcache intl sockets; \
    pecl install redis-6.1.0 && docker-php-ext-enable redis; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

# Composer binary (for cli use inside container)
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# PHP / FPM config
COPY docker/app/php.ini       /usr/local/etc/php/conf.d/zz-voicra.ini
COPY docker/app/php-fpm.conf  /usr/local/etc/php-fpm.d/zz-voicra.conf
COPY docker/app/opcache.ini   /usr/local/etc/php/conf.d/zz-opcache.ini

# PHP-FPM healthcheck (status endpoint)
RUN curl -fsSL -o /usr/local/bin/php-fpm-healthcheck \
        https://raw.githubusercontent.com/renatomefi/php-fpm-healthcheck/master/php-fpm-healthcheck \
    && chmod +x /usr/local/bin/php-fpm-healthcheck

WORKDIR /var/www

# Application source
COPY --chown=${WWW_USER}:${WWW_USER} src/ /var/www/

# Vendor + built assets from earlier stages
COPY --from=composer-deps --chown=${WWW_USER}:${WWW_USER} /app/vendor      /var/www/vendor
COPY --from=node-build    --chown=${WWW_USER}:${WWW_USER} /app/public/build /var/www/public/build

# Remove stale Laravel package discovery cache generated outside the no-dev image
RUN rm -f /var/www/bootstrap/cache/packages.php /var/www/bootstrap/cache/services.php || true \
    && composer dump-autoload --optimize --classmap-authoritative --no-dev --working-dir=/var/www \
    && php /var/www/artisan package:discover --ansi

# Supervisord configs (queue/horizon/scheduler — used by horizon/scheduler containers)
COPY docker/app/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/app/supervisor.d/    /etc/supervisor/conf.d/

# Entrypoint
COPY docker/app/entrypoint.sh /usr/local/bin/voicra-entrypoint
RUN chmod +x /usr/local/bin/voicra-entrypoint

# Storage perms
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
             storage/logs bootstrap/cache \
    && chown -R ${WWW_USER}:${WWW_USER} storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

USER ${WWW_USER}

EXPOSE 9000
ENTRYPOINT ["/usr/bin/tini", "--", "/usr/local/bin/voicra-entrypoint"]
CMD ["php-fpm", "-F"]
