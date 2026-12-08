FROM php:8.2-apache

# Install required PHP extensions and enable Apache headers module
RUN docker-php-ext-install pdo_mysql opcache \
    && a2enmod headers

# Configure Apache dynamic port (Render injects PORT) and production PHP settings
ENV PORT=80
COPY docker/ports.conf /etc/apache2/ports.conf
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-production.ini

# Copy only runtime web application files
WORKDIR /var/www/html
COPY index.php /var/www/html/index.php
COPY assets /var/www/html/assets
COPY auth /var/www/html/auth
COPY config /var/www/html/config
COPY includes /var/www/html/includes
COPY pages /var/www/html/pages

RUN rm -f /var/www/html/config/database.local.php /var/www/html/config/*.pem \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["sh", "-c", "export PORT=${PORT:-80}; exec apache2-foreground"]
