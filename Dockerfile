FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    nginx \
    supervisor \
    git \
    curl \
    nodejs \
    npm \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    oniguruma-dev \
    linux-headers \
    imagemagick \
    libheif \
    $PHPIZE_DEPS

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    opcache

RUN pecl install redis \
    && docker-php-ext-enable redis

# PHP upload limits
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/upload-limits.ini \
    && echo "post_max_size = 100M" >> /usr/local/etc/php/conf.d/upload-limits.ini \
    && echo "max_file_uploads = 20" >> /usr/local/etc/php/conf.d/upload-limits.ini \
    && echo "max_input_time = 300" >> /usr/local/etc/php/conf.d/upload-limits.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/upload-limits.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/upload-limits.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

COPY . .

RUN npm run build

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 8000

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]