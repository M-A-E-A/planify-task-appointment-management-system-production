FROM php:8.2-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libsqlite3-0 \
    && docker-php-ext-install pdo_mysql pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html

RUN touch /var/www/html/storage/planify.db

EXPOSE 9000

CMD ["php-fpm"]
