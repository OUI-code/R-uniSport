FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite 
COPY index.php reunisport.css connexion.php /var/www/html/
