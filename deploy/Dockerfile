# The site for a real server with 2 GB of memory, see README.md. The folder of the build is app/computer_components.
FROM php:8.4-apache AS php
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl gd opcache pcntl \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/quiet.conf \
    && printf 'ServerLimit 20\nMaxRequestWorkers 20\nMaxSpareServers 5\nMaxConnectionsPerChild 1000\n' > /etc/apache2/conf-available/workers.conf \
    && a2enconf quiet workers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'memory_limit=128M\nexpose_php=Off\nopcache.validate_timestamps=0\n' > "$PHP_INI_DIR/conf.d/site.ini"

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# the extensions are in the image of the site, not in this one
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM php AS site
LABEL project=computer-components
WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && php artisan package:discover
COPY --from=scripts start.sh /usr/local/bin/start-site
CMD ["sh", "/usr/local/bin/start-site"]
