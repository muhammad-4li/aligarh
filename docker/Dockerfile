FROM php:8.4-apache

# Install system dependencies and PHP extensions
RUN apt-get update && \
    apt-get install -y \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        zip \
        unzip \
        curl \
        gnupg \
        ca-certificates \
        git \
        nano && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install pdo pdo_mysql gd zip exif && \
    a2enmod rewrite

# Copy custom Apache virtual host configuration
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf

# PHP settings: upload size limits, memory for shrinking photos, no errors shown to visitors
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-aligarh.ini

# Install Composer globally
RUN curl -sS https://getcomposer.org/installer | php && \
    mv composer.phar /usr/local/bin/composer && \
    chmod +x /usr/local/bin/composer

# Node.js 24 with npm 11, for the new screens' front end (Vue + Vite):
#   docker compose exec web npm install
#   docker compose exec web npm run build
RUN curl -fsSL https://deb.nodesource.com/setup_24.x | bash - && \
    apt-get install -y nodejs && \
    npm install -g npm@11 && \
    rm -rf /var/lib/apt/lists/* /root/.npm

EXPOSE 80 5173
