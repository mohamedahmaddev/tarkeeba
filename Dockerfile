FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev unzip nginx gettext-base ca-certificates \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo_pgsql

# The official image already ships mbstring and opcache; only build what is missing.
RUN php -m | grep -qix mbstring || docker-php-ext-install mbstring
RUN php -m | grep -qix opcache || docker-php-ext-install opcache
RUN php -m | grep -qix zip || (apt-get update && apt-get install -y --no-install-recommends libzip-dev && docker-php-ext-install zip && rm -rf /var/lib/apt/lists/*)

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts \
    && composer dump-autoload --optimize --no-interaction

COPY docker/entrypoint.sh /entrypoint.sh
COPY docker/nginx.conf.template /var/www/html/docker/nginx.conf.template
COPY docker/php.ini /usr/local/etc/php/conf.d/tarkeeba.ini
RUN chmod +x /entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["/entrypoint.sh"]
