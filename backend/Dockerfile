FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql mbstring && docker-php-ext-enable pdo_mysql
RUN echo "date.timezone=Europe/Istanbul" > /usr/local/etc/php/conf.d/timezone.ini
RUN a2enmod headers rewrite
COPY apache-security.conf /etc/apache2/conf-available/security-extra.conf
RUN a2enconf security-extra
COPY api/ /var/www/html/api/
