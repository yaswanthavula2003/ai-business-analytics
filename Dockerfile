
# STAGE 1: FRONTEND BUILD
FROM node:26-alpine AS frontend

WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build


# STAGE 2: LARAVEL PHP APPLICATION
FROM php:8.4-apache

WORKDIR /var/www/html


# SYSTEM DEPENDENCIES
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    libonig-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && rm -rf /var/lib/apt/lists/*


# POSTGRESQL EXTENSIONS
RUN docker-php-ext-install -j$(nproc) \
    pdo_pgsql \
    pgsql


# OTHER PHP EXTENSIONS
RUN docker-php-ext-install -j$(nproc) \
    mbstring \
    bcmath \
    zip \
    intl \
    exif \
    opcache


# GD EXTENSION
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd


# COMPOSER
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# APACHE CONFIGURATION
RUN a2enmod rewrite headers

RUN sed -ri \
    -e 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/*.conf


# LARAVEL SOURCE CODE
COPY . .


# FRONTEND ASSETS
COPY --from=frontend /app/public/build /var/www/html/public/build


# COMPOSER DEPENDENCIES
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader


# LARAVEL PERMISSIONS
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache


EXPOSE 80

CMD ["apache2-foreground"]
