# syntax=docker/dockerfile:1
# Imagen del backend Laravel (práctica 4.3, guía del grupo 5).

# ---------- Etapa 1: dependencias de PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---------- Etapa 2: imagen que se ejecuta ----------
FROM php:8.3-cli
WORKDIR /app

# Driver de PostgreSQL para PDO: el backend guarda sus datos en el nodo db.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && apt-get clean

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
USER www-data

# El backend escucha en el 8000 solo dentro de la red interna; no se publica
# en el anfitrión. Las solicitudes entran por el proxy NGINX.
EXPOSE 8000

# php artisan serve es un servidor de laboratorio.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
