FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libwebp-dev libxml2-dev libzip-dev libsqlite3-dev libpq-dev \
        pkg-config unzip nginx gettext-base \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd

RUN docker-php-ext-install pdo_pgsql \
    && docker-php-ext-install pdo_sqlite \
    && docker-php-ext-install mbstring \
    && docker-php-ext-install zip \
    && docker-php-ext-install opcache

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
