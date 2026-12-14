FROM php:8.3-apache
# pdo_mysql : pour parler à MySQL
# rewrite + AllowOverride : pour que le fichier .htaccess fonctionne
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
COPY src/ /var/www/html/
COPY tests/ /var/www/tests/
