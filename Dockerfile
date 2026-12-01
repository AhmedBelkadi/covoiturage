FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

ENV APP_ENV=prod \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# Dependencies first: this layer is rebuilt only when they change.
# Development packages stay in the image: they load the demo data and run the tests.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader

COPY . .

# APP_SECRET here only serves the build; the real one is set when the container starts.
RUN mkdir -p var \
    && composer dump-autoload --optimize \
    && APP_SECRET=build-only composer run-script post-install-cmd \
    && APP_SECRET=build-only php bin/console asset-map:compile

ENTRYPOINT ["sh", "/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
