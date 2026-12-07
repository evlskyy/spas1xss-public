FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install mbstring curl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html

RUN mkdir -p /var/www/spas1xss-data \
    && chown -R www-data:www-data /var/www/html /var/www/spas1xss-data \
    && chmod 755 /var/www/html \
    && chmod 700 /var/www/spas1xss-data

EXPOSE 80