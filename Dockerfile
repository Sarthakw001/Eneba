# One image with everything: React build + Symfony API, served by Apache.
# Works on any Docker host (Render, Railway, Fly.io, a VPS, your Mac).

# ---------- 1) Build the React app ----------
FROM node:22-alpine AS frontend
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

# ---------- 2) Runtime: PHP 8.3 + Apache (+ optional built-in MariaDB) ----------
FROM php:8.3-apache

# PHP extensions we need, and MariaDB server for the zero-config demo mode (see docker/entrypoint.sh).
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev unzip mariadb-server mariadb-client \
 && docker-php-ext-install intl pdo_mysql opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf

ENV APP_ENV=prod \
    COMPOSER_ALLOW_SUPERUSER=1 \
    APP_DEBUG=0 \
    PORT=8080

WORKDIR /var/www/app

# PHP packages are installed inside this image, so they match its PHP version and extensions.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY backend/composer.json backend/composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize
# The React build goes next to index.php: Apache serves the files, Symfony serves /api.
COPY --from=frontend /app/dist/ ./public/

RUN rm -rf var/cache var/log .env.local \
 && mkdir -p var \
 && chown -R www-data:www-data var

COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

EXPOSE 8080
ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
