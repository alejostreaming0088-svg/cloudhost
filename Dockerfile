FROM php:8.3-fpm-alpine

RUN apk add --no-cache mariadb-client unzip zip curl libzip-dev zlib-dev \
    && docker-php-ext-install pdo_mysql zip

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

EXPOSE 9000
CMD ["php-fpm"]
