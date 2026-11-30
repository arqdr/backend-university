FROM php:8.4-apache

RUN docker-php-ext-install mysqli \
    && apt-get update \
    && apt-get install -y --no-install-recommends procps \
    && rm -rf /var/lib/apt/lists/*

COPY index.php /var/www/html/index.php
COPY style.css /var/www/html/style.css
COPY drawer /var/www/html/drawer
COPY sorting /var/www/html/sorting
COPY server-info /var/www/html/server-info
COPY api /var/www/html/api
COPY practice4 /var/www/html/practice4
COPY php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini
