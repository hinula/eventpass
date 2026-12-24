FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql
RUN a2enmod headers
COPY apache-security.conf /etc/apache2/conf-available/security-extra.conf
RUN a2enconf security-extra
COPY api/ /var/www/html/api/
