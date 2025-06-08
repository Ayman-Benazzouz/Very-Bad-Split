FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql

RUN a2enmod rewrite

COPY apache-config.conf /etc/apache2/sites-available/000-default.conf
