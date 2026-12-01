FROM php:8.3-fpm-alpine

RUN apk add --no-cache mariadb-client unzip zip nginx curl libzip-dev zlib-dev \
    && docker-php-ext-install pdo_mysql zip

RUN addgroup -g 82 -S www-data 2>/dev/null || true
RUN adduser -u 82 -S -D -G www-data www-data 2>/dev/null || true

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html
RUN mkdir -p /var/www/html/storage/logs /var/www/html/storage/backups /var/www/html/storage/temporary /var/www/html/clientes

EXPOSE 9000
CMD ["php-fpm"]
