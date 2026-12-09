# ---- Tahap 1: build dependensi (git, unzip, composer hanya ada di sini) ----
FROM php:8.3.30-cli-alpine3.23 AS vendor

RUN apk add --no-cache git unzip

COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --no-autoloader

COPY . .

RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        database \
    && touch database/database.sqlite

# ---- Tahap 2: runtime kecil, tanpa git/unzip/composer ----
FROM php:8.3.30-cli-alpine3.23

# mbstring dan pdo_sqlite sudah bawaan image resmi; hanya pdo_mysql yang ditambah.
# Paket build (PHPIZE_DEPS) dipasang dan dihapus otomatis oleh docker-php-ext-install.
RUN docker-php-ext-install pdo_mysql

WORKDIR /var/www/html

# Kode aplikasi dan vendor milik root: proses www-data hanya bisa membaca, tidak mengubah.
COPY --from=vendor /app ./

# Hanya folder yang memang ditulis Laravel yang dimiliki www-data.
COPY --from=vendor --chown=www-data:www-data /app/storage ./storage
COPY --from=vendor --chown=www-data:www-data /app/bootstrap/cache ./bootstrap/cache
COPY --from=vendor --chown=www-data:www-data /app/database ./database

USER www-data

EXPOSE 8000

CMD ["sh", "-c", "php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --port=8000"]
