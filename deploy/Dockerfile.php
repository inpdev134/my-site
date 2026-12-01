FROM php:8.4-fpm-alpine

RUN apk add --no-cache oniguruma-dev \
  && docker-php-ext-install pdo_mysql mbstring opcache \
  && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts

COPY backend/ ./
RUN mkdir -p bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
  && php artisan package:discover --ansi \
  && chown -R www-data:www-data storage bootstrap/cache

COPY deploy/php-entrypoint.sh /usr/local/bin/php-entrypoint.sh
RUN chmod +x /usr/local/bin/php-entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/php-entrypoint.sh"]
