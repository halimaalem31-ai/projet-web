FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql
RUN printf "display_errors=Off\nlog_errors=On\n" > /usr/local/etc/php/conf.d/lab.ini \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername
