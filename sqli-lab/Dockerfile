FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf "display_errors=Off\nlog_errors=On\n" > /usr/local/etc/php/conf.d/lab.ini
COPY . /var/www/html