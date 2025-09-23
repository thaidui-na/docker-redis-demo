FROM php:8.3.9-apache

# Composer version
ENV COMPOSER_VERSION=2.7.7

RUN apt-get update \
    && apt-get install -y \
        curl \
        zip \
        unzip \
        git \
        supervisor \
        libpng-dev \
        libpq-dev \
        libzip-dev \
        libexif-dev \
        gnupg \
        tzdata \
    && docker-php-ext-install \
        bcmath \
        gd \
        opcache \
        sockets \
        zip \
        exif \
        pdo_mysql \
        mysqli \
    && docker-php-ext-enable pdo_mysql mysqli

# Xdebug
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Redis extension
RUN pecl install redis \
    && docker-php-ext-enable redis

# Apache document root
ENV APACHE_DOCUMENT_ROOT /var/www/html
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf

# Composer
RUN curl -sS https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer --version=${COMPOSER_VERSION}

# Enable Apache modules
RUN a2enmod rewrite

# Add user
RUN useradd -ms /bin/bash -u 1000 app

# Default command: run Apache
CMD ["apache2-foreground"]
