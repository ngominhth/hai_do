FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql
COPY public/ /var/www/html/
RUN printf '%s\n' '<Directory /var/www/html/charts>' '<FilesMatch "^(grid\.bin|grid\.json)$">' 'Require all denied' '</FilesMatch>' '</Directory>' > /etc/apache2/conf-available/marine.conf && a2enconf marine
