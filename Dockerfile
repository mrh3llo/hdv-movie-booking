FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        libcurl4-openssl-dev \
        libonig-dev \
        libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql curl mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN printf '%s\n' \
        'error_reporting = E_ALL' \
        'log_errors = On' \
        'display_errors = Off' \
        'error_log = /dev/stderr' \
    > /usr/local/etc/php/conf.d/zz-render-logging.ini

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app
COPY src/backend/composer.json src/backend/composer.lock ./src/backend/
RUN cd /var/www/app/src/backend \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts

COPY src/backend/ /var/www/app/src/backend/
RUN cd /var/www/app/src/backend \
    && composer dump-autoload --no-dev --optimize --no-interaction --no-scripts
COPY src/database/fixtures/ /var/www/app/src/database/fixtures/
COPY src/backend/docker/start.sh /usr/local/bin/start-cinema-api
COPY src/backend/docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN chmod 0755 /usr/local/bin/start-cinema-api \
    && mkdir -p /var/www/app/src/logs \
    && chown -R www-data:www-data /var/www/app/src/logs

ENV PORT=10000 APP_ENV=production APP_DEBUG=false
EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl --fail "http://127.0.0.1:${PORT:-10000}/health" || exit 1
ENTRYPOINT ["start-cinema-api"]
