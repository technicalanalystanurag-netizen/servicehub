# Multi-stage Dockerfile for Laravel Octane with Swoole
# ----------------------------------------------------------

# ---- Base Image ----
FROM php:8.3-cli-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    linux-headers \
    $PHPIZE_DEPS \
    nginx \
    supervisor \
    curl \
    git \
    unzip \
    libzip-dev \
    zip \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    libxml2-dev \
    oniguruma-dev \
    icu-dev \
    postgresql-dev \
    mysql-client \
    redis \
    # Swoole dependencies
    openssl-dev \
    pcre-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    pdo_pgsql \
    zip \
    gd \
    intl \
    mbstring \
    opcache \
    bcmath \
    pcntl \
    sockets \
    && pecl install swoole \
    && docker-php-ext-enable swoole \
    && rm -rf /tmp/pear

# Configure PHP
RUN echo "memory_limit=512M" > /usr/local/etc/php/conf.d/memory.ini \
    && echo "max_execution_time=300" > /usr/local/etc/php/conf.d/execution.ini \
    && echo "opcache.enable=1" > /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.memory_consumption=256" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.interned_strings_buffer=16" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.max_accelerated_files=20000" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.validate_timestamps=0" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "swoole.use_shortname=Off" > /usr/local/etc/php/conf.d/swoole.ini \
    && echo "swoole.enable_coroutine=On" >> /usr/local/etc/php/conf.d/swoole.ini

# Install Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ---- Dependencies Stage ----
FROM base AS dependencies

# Copy composer files first for caching
COPY composer.json composer.lock ./

# Install PHP dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    && composer clear-cache

# ---- Frontend Build Stage ----
FROM node:20-alpine AS frontend

WORKDIR /var/www/html

COPY package*.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ---- Production Stage ----
FROM base AS production

WORKDIR /var/www/html

# Copy vendor from dependencies stage
COPY --from=dependencies /var/www/html/vendor ./vendor

# Copy application code
COPY . .

# Copy built frontend assets (Vite emits public/build + .vite/manifest.json;
# there is no Laravel Mix manifest in this project).
COPY --from=frontend /var/www/html/public/build ./public/build

# Copy configuration files
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/conf.d /etc/nginx/conf.d

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache \
    && find /var/www/html/storage -type f -exec chmod 644 {} \; \
    && find /var/www/html/storage -type d -exec chmod 755 {} \; \
    && find /var/www/html/bootstrap/cache -type f -exec chmod 644 {} \; \
    && find /var/www/html/bootstrap/cache -type d -exec chmod 755 {} \;

# Create storage link
RUN php artisan storage:link || true

# Generate optimized autoloader
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# Cache configuration
RUN php artisan config:cache || true \
    && php artisan route:cache || true \
    && php artisan view:cache || true \
    && php artisan event:cache || true

# Generate Swagger documentation
RUN php artisan l5-swagger:generate || true

# Expose ports
EXPOSE 8000 443

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=40s --retries=3 \
    CMD php artisan octane:status || exit 1

# Entrypoint
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php", "artisan", "octane:start", "--server=swoole", "--host=0.0.0.0", "--port=8000", "--workers=8", "--max-requests=500"]