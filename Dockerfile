FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

FROM php:8.4-apache AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd mbstring opcache pdo_pgsql xml zip \
    && CFLAGS="-Wno-attribute-warning" docker-php-ext-install -j"$(nproc)" curl \
    && a2enmod headers rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

FROM php-base AS app-build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p storage/app/private/bukti storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

FROM php-base AS runtime

WORKDIR /var/www/html

COPY --from=app-build --chown=www-data:www-data /var/www/html /var/www/html

EXPOSE 80 10000

CMD ["sh", "-c", "port=\"${PORT:-80}\" && sed -ri \"s/Listen 80/Listen ${port}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost .:80>/<VirtualHost *:${port}>/\" /etc/apache2/sites-available/000-default.conf && php artisan migrate --force && php artisan db:seed --force && exec apache2-foreground"]
