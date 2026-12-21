FROM php:8.4-fpm-alpine

RUN apk add --no-cache git curl zip unzip icu-dev libzip-dev oniguruma-dev postgresql-dev \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pgsql intl zip bcmath opcache

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
