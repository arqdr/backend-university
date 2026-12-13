FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends procps unzip libpng-dev libfreetype6-dev fonts-dejavu-core \
    && docker-php-ext-configure gd --with-freetype \
    && docker-php-ext-install -j"$(nproc)" mysqli gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /opt/backend
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist
COPY src/ src/
COPY bin/ bin/
RUN php bin/generate-fixtures.php

WORKDIR /var/www/html
COPY index.php /var/www/html/index.php
COPY style.css /var/www/html/style.css
COPY drawer /var/www/html/drawer
COPY sorting /var/www/html/sorting
COPY server-info /var/www/html/server-info
COPY api /var/www/html/api
COPY practice4 /var/www/html/practice4
COPY stats /var/www/html/stats
COPY php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini
