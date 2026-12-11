FROM php:8.2-apache

# Chỉ build trên Render; không cần Docker Desktop tại máy phát triển.
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
RUN php -r 'foreach (["pdo_pgsql","curl","mbstring","openssl","json"] as $module) { if (!extension_loaded($module)) { throw new RuntimeException("Missing PHP extension: " . $module); } }'
ENV PORT=10000 APP_ENV=production APP_DEBUG=false
RUN printf 'Listen ${PORT}\n' > /etc/apache2/ports.conf
COPY src/backend/docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY src/backend/ /var/www/app/src/backend/
COPY src/database/fixtures/ /var/www/app/src/database/fixtures/
RUN mkdir -p /var/www/app/src/logs && chown www-data:www-data /var/www/app/src/logs
WORKDIR /var/www/app
EXPOSE 10000
CMD ["apache2-foreground"]
