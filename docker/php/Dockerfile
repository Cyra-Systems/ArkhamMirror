# syntax=docker/dockerfile:1.7
ARG PHP_VERSION=8.3
ARG NODE_VERSION=20

# -------------------------------------------------------------------------
# Stage 1 — vendor (composer install)
# -------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY laravel/composer.json laravel/composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_ALLOW_SUPERUSER=1 composer install \
        --no-interaction --no-dev --no-scripts --no-progress \
        --prefer-dist --optimize-autoloader

# -------------------------------------------------------------------------
# Stage 2 — assets (vite build)
# -------------------------------------------------------------------------
FROM node:${NODE_VERSION}-alpine AS assets
WORKDIR /app
COPY laravel/package.json laravel/package-lock.json* laravel/vite.config.js laravel/postcss.config.js laravel/tailwind.config.js ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund --prefer-offline || npm install
COPY laravel/resources ./resources
RUN npm run build

# -------------------------------------------------------------------------
# Stage 3 — runtime (php-fpm)
# -------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS runtime

# Install system deps + PHP extensions
RUN set -eux; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        autoconf gcc g++ make \
        postgresql-dev \
        libpng-dev libjpeg-turbo-dev freetype-dev \
        oniguruma-dev libxml2-dev libzip-dev icu-dev \
        ; \
    apk add --no-cache \
        bash curl ca-certificates tini \
        postgresql-libs libpng libjpeg-turbo freetype \
        libzip icu-libs oniguruma \
        ; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql pgsql gd intl zip bcmath mbstring exif opcache pcntl; \
    pecl install redis; \
    docker-php-ext-enable redis; \
    apk del --no-network .build-deps; \
    rm -rf /tmp/* /var/cache/apk/*

# Production php.ini
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-shattered.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf

# Non-root user already exists as www-data (uid 82 in alpine fpm image)
WORKDIR /var/www/html

# Application code + vendor + built assets
COPY --chown=www-data:www-data laravel/ ./
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Storage permissions
RUN set -eux; \
    mkdir -p storage/framework/{cache,sessions,testing,views} storage/logs bootstrap/cache; \
    chown -R www-data:www-data storage bootstrap/cache; \
    chmod -R ug+rwX storage bootstrap/cache

# Drop privileges
USER www-data

EXPOSE 9000
ENTRYPOINT ["/sbin/tini", "--"]
CMD ["php-fpm", "--nodaemonize"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php-fpm -t || exit 1
