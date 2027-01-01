# CakePHP 6.x needs PHP 8.5, so both targets are measured on the same 8.5 build.
FROM php:8.5-cli

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends git unzip libicu-dev; \
    docker-php-ext-install -j "$(nproc)" intl pcntl; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-cakebench.ini

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_CACHE_DIR=/tmp/composer-cache
WORKDIR /bench
