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
# apk upgrade: ambil tambalan paket Alpine yang terbit setelah base image dibuat
# (mis. busybox CVE-2026-140044, zlib CVE-2026-85091 dari hasil Trivy).
RUN apk upgrade --no-cache \
    && docker-php-ext-install pdo_mysql

WORKDIR /var/www/html

# Satu COPY --chown untuk seluruh aplikasi. Jangan menimpa folder yang sudah ada
# dengan COPY --chown kedua: folder yang sudah ada tetap milik root, sehingga
# bootstrap/cache tidak bisa ditulis dan artisan gagal saat start.
COPY --from=vendor --chown=www-data:www-data /app ./

USER www-data

EXPOSE 8000

CMD ["sh", "-c", "php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --port=8000"]
