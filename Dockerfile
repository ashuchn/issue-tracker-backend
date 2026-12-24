# Stage 1: Install production PHP dependencies via Composer
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Stage 2: Minimal PHP 8.2-FPM runtime on Alpine
FROM php:8.2-fpm-alpine

ARG user=laravel
ARG uid=1000

# Install only runtime libraries + temporary build dependencies, compile extensions, then delete build deps
RUN apk add --no-cache \
        libpq \
        libpng \
        libzip \
        oniguruma \
        libxml2 \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        libpng-dev \
        libzip-dev \
        oniguruma-dev \
        libxml2-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        opcache \
    && apk del .build-deps

# Create non-root user (Alpine uses adduser instead of useradd)
RUN addgroup -g $uid -S $user \
    && adduser -u $uid -S $user -G $user -h /home/$user \
    && addgroup $user www-data \
    && mkdir -p /home/$user/.composer \
    && chown -R $user:$user /home/$user

WORKDIR /var/www

# Copy application code & pre-built vendor directory
COPY --chown=$user:$user . .
COPY --from=vendor --chown=$user:$user /app/vendor ./vendor
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf
COPY docker/php/production.ini /usr/local/etc/php/conf.d/production.ini

USER $user
CMD ["php-fpm", "-F"]