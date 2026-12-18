# Apache + PHP sur Debian (technologies imposées)
FROM php:8.4-apache-trixie

# git et unzip servent à Composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip
RUN docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer

# Seul public/ est accessible, et les URL qui ne sont pas des fichiers vont à index.php (Slim)
RUN sed -i 's#/var/www/html#/var/www/html/public\n\tFallbackResource /index.php#' /etc/apache2/sites-available/000-default.conf

# Taille maximum d'un fichier envoyé (certificat médical), 2 Mo par défaut
RUN echo "upload_max_filesize=5M" > /usr/local/etc/php/conf.d/envois.ini
