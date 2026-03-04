FROM php:8.1-fpm

RUN apt-get update && apt-get install -y \
    ffmpeg \
    libmagickwand-dev \
    supervisor

RUN pecl install -o -f redis \
    &&  rm -rf /tmp/pear \
    &&  docker-php-ext-enable redis

RUN pecl install imagick


# Configure
RUN docker-php-ext-configure gd --with-jpeg=/usr/include/ --with-freetype=/usr/include/

RUN docker-php-ext-install gd pdo pdo_mysql

RUN docker-php-ext-enable gd imagick

RUN mkdir -p "/etc/supervisor/logs"

CMD ["/usr/bin/supervisord", "-n", "-c",  "/etc/supervisor/supervisord.conf"]
