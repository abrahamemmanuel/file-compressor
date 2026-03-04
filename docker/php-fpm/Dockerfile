# Build context is project root!!!
FROM php:8.1-fpm

ARG user=www-data

# Set working directory
WORKDIR /var/www/html

# -----------------------------------------------------
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    imagemagick \
    unzip \
    gnupg \
    ffmpeg \
    libmagickwand-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure
RUN docker-php-ext-configure gd --with-jpeg=/usr/include/ --with-freetype=/usr/include/
# Install
RUN docker-php-ext-install pdo pdo_mysql mbstring exif pcntl zip gd pcntl opcache bcmath
RUN pecl install imagick

RUN pecl install -o -f redis \
    &&  rm -rf /tmp/pear

# Enable
RUN docker-php-ext-enable imagick gd bcmath pcntl opcache redis
# -----------------------------------------------------

# Install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Add user for laravel application
# RUN groupadd -g 1000 ${user}
# RUN useradd -u 1000 -ms /bin/bash -g ${user} ${user}

# Copy existing application directory contents
COPY . /var/www/html

# Copy existing application directory permissions
COPY --chown=${user}:${user} . /var/www/html

# Change current user to www
USER ${user}

# Expose port 9000 and start php-fpm server
EXPOSE 9000

CMD ["php-fpm"]