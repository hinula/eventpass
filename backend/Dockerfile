
FROM php:8.2-apache

# PHP eklentileri için gerekli sistem kütüphanelerini yükle
RUN apt-get update && apt-get install -y --no-install-recommends \
    libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

# Türkiye saat dilimi
RUN echo "date.timezone=Europe/Istanbul" > /usr/local/etc/php/conf.d/timezone.ini

# Apache modülleri
RUN a2enmod headers rewrite

# Güvenlik ayarları
COPY apache-security.conf /etc/apache2/conf-available/security-custom.conf
RUN a2enconf security-custom

WORKDIR /var/www/html

COPY api/ /var/www/html/api/
COPY database/ /var/www/html/database/

EXPOSE 80
