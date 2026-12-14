# Apache + PHP sur Debian (technologies imposées)
FROM php:8.4-apache-trixie

# git et unzip servent à Composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip
RUN docker-php-ext-install pdo_mysql
RUN a2enmod rewrite

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer

COPY apache.conf /etc/apache2/sites-available/000-default.conf
