# ---- Etapa 1: instalar dependencias PHP (PHPMailer) con Composer ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# ---- Etapa 2: imagen final PHP + Apache ----
FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

# Apache escucha en el puerto 10000 (el que espera Render)
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/
COPY --from=vendor /app/vendor /var/www/html/vendor

RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000
