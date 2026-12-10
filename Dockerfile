# syntax=docker/dockerfile:1

############################
# 1. Aset frontend (Vite)
############################
FROM node:24-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

############################
# 2. Dependensi PHP
############################
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader \
    --ignore-platform-reqs

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

############################
# 3. Runtime: PHP-FPM + Nginx
############################
FROM php:8.4-fpm-bookworm AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PHP_OPCACHE_ENABLE=1

RUN apt-get update && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        nginx \
        supervisor \
        gettext-base \
        curl \
        libpq-dev \
        libzip-dev \
        libonig-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        mbstring \
        bcmath \
        curl \
        dom \
        xml \
        zip \
        opcache \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY ml-monitoring-gizi/app/ml2/model/basis_resep.csv /var/www/html/ml-monitoring-gizi/app/ml2/model/basis_resep.csv

RUN rm -f /var/www/html/.env /var/www/html/.env.* /var/www/html/railway.env.example \
    && rm -rf /var/www/html/public/hot \
    && mkdir -p \
        /var/www/html/storage/framework/cache \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache

RUN rm -f /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf \
    && mkdir -p /etc/nginx/templates /etc/supervisor/conf.d

COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/start.sh docker/migrate.sh /usr/local/bin/

RUN chmod +x /usr/local/bin/start.sh /usr/local/bin/migrate.sh

EXPOSE 8080

CMD ["start.sh"]
