FROM php:8.3.37-fpm-alpine

# Install Composer binary inside container
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN apk add --no-cache \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    zip \
    libzip-dev \
    oniguruma-dev \
    git \
    && docker-php-ext-install pdo pdo_mysql bcmath gd zip opcache \
    && echo "upload_max_filesize = 64M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "session.upload_progress.enabled = Off" > /usr/local/etc/php/conf.d/security.ini \
    && echo "zend.exception_ignore_args = On" >> /usr/local/etc/php/conf.d/security.ini \
    && echo "expose_php = Off" >> /usr/local/etc/php/conf.d/security.ini

# Install MariaDB/MySQL dump client for Spatie pre-migration backups against MySQL 8.0
RUN apk add --no-cache mariadb-client mariadb-connector-c \
    && mkdir -p /etc/my.cnf.d \
    && printf "[client]\nssl-verify-server-cert=0\n\n[mysqldump]\nno-tablespaces\n" > /etc/my.cnf.d/client.cnf

WORKDIR /var/www/html

