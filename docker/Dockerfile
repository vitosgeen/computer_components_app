FROM php:8.4-apache

RUN apt update


# Install dependencies
RUN apt install -y libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev libonig-dev libxml2-dev git unzip libxslt-dev libpq-dev
RUN apt-get update \
    && apt-get install -y \
        librabbitmq-dev \
        libssh-dev \
    && docker-php-ext-install \
        bcmath \
        sockets \
    && pecl install amqp \
    && docker-php-ext-enable amqp \
    && pecl install redis \
    && docker-php-ext-enable redis
# Install PHP extensions
RUN docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql
RUN docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype
RUN docker-php-ext-install pdo pdo_mysql zip gd mbstring xml
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli
RUN docker-php-ext-install pdo pdo_pgsql pgsql
RUN apt-get install -y libicu-dev
RUN docker-php-ext-install intl
RUN docker-php-ext-install xsl

# # # Install Node.js
# RUN apt-get install -y curl
# RUN curl -sL https://deb.nodesource.com/setup_14.x | bash - 
# RUN apt-get install -y nodejs

# increase memory limit
RUN echo "memory_limit=512M" > /usr/local/etc/php/conf.d/memory-limit.ini

# Enable Apache mod_rewrite
RUN command a2enmod rewrite
RUN service apache2 restart

# # # Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# # # Install Artisan
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=artisan

# # # Set working directory
WORKDIR /var/www/html

RUN chown -R www-data:www-data /var/www/html

COPY config/apache/apache-config.conf /etc/apache2/sites-available/000-default.conf

# # # Start Apache
CMD ["apache2-foreground"] 

