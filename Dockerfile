
# ==========================================
# STAGE 1: FRONTEND BUILD
# ==========================================

FROM node:26-alpine AS frontend

WORKDIR /app

COPY package*.json ./

RUN npm ci

COPY . .

RUN npm run build


# ==========================================
# STAGE 2: PHP + APACHE + LARAVEL
# ==========================================

FROM php:8.4-apache

WORKDIR /var/www/html


# ==========================================
# SYSTEM DEPENDENCIES
# ==========================================

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && rm -rf /var/lib/apt/lists/*


# ==========================================
# PHP POSTGRESQL EXTENSIONS
# ==========================================

RUN docker-php-ext-install -j$(nproc) \
    pdo_pgsql \
    pgsql


# ==========================================
# OTHER PHP EXTENSIONS
# ==========================================

RUN docker-php-ext-install -j$(nproc) \
    mbstring \
    bcmath \
    zip \
    intl \
    exif \
    opcache


# ==========================================
# GD EXTENSION
# ==========================================

RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg

RUN docker-php-ext-install -j$(nproc) gd


# ==========================================
# COMPOSER INSTALLATION
# ==========================================

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# ==========================================
# APACHE CONFIGURATION
# ==========================================

RUN a2enmod rewrite headers

RUN sed -ri \
    -e 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/*.conf


# ==========================================
# COPY LARAVEL APPLICATION
# ==========================================

COPY . .


# ==========================================
# FRONTEND ASSETS
# ==========================================

COPY --from=frontend /app/public/build /var/www/html/public/build


# ==========================================
# LARAVEL DEPENDENCIES
# ==========================================

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader


# ==========================================
# STORAGE PERMISSIONS
# ==========================================

RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache


# ==========================================
# START APPLICATION
# ==========================================

EXPOSE 80

CMD ["apache2-foreground"]
