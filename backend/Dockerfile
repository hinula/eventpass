FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
COPY frontend/ /var/www/html/
COPY backend/api/ /var/www/html/api/
COPY backend/lib/ /var/www/lib/
COPY backend/start.sh /start.sh
RUN sed -i 's/\r$//' /start.sh
CMD ["sh", "/start.sh"]
