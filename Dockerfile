FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
        libxml2-dev \
        openssl-dev \
        curl-dev \
        oniguruma-dev \
    && docker-php-ext-install \
        soap \
        dom \
        curl

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/nfe-abi

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

COPY . .

RUN chown -R www-data:www-data /var/www/nfe-abi/storage \
    && chmod -R 755 /var/www/nfe-abi/storage

EXPOSE 9000
CMD ["php-fpm"]
