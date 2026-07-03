FROM php:8.2-fpm

# Dependências de sistema
RUN apt-get update && apt-get install -y \
        libzip-dev zip unzip libpng-dev libjpeg-dev libfreetype6-dev \
        libonig-dev default-mysql-client \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install pdo pdo_mysql mysqli gd zip mbstring opcache \
    && rm -rf /var/lib/apt/lists/*

# Configuração recomendada de produção do PHP
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=8'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'upload_max_filesize=10M'; \
        echo 'post_max_size=12M'; \
        echo 'memory_limit=256M'; \
        echo 'max_execution_time=60'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
    } > /usr/local/etc/php/conf.d/ubisse-production.ini

WORKDIR /var/www/html

COPY . /var/www/html

RUN mkdir -p storage/cache storage/emails storage/backups public/uploads \
    && chown -R www-data:www-data /var/www/html

EXPOSE 9000
CMD ["php-fpm"]
