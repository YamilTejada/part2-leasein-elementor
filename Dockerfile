FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

# Serve only the public directory; application internals stay outside the web root.
RUN sed -i 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf

RUN chown -R www-data:www-data /var/www/html

CMD ["/bin/sh", "-c", "PORT_TO_USE=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT_TO_USE}/g\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT_TO_USE}>/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
