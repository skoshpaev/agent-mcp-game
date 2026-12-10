FROM composer:2.11.3 AS composer-binary

FROM php:8.4.28-fpm-alpine3.25

RUN set -eux; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        postgresql-dev; \
    docker-php-ext-install -j"$(nproc)" \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        zip; \
    apk del .build-deps; \
    apk add --no-cache \
        icu-libs \
        libpq \
        libzip \
        oniguruma

COPY --from=composer-binary /usr/bin/composer /usr/local/bin/composer
COPY docker/php/zz-app.ini "$PHP_INI_DIR/conf.d/zz-app.ini"

WORKDIR /var/www/html
