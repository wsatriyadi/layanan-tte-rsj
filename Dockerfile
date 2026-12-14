FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan Laravel + Dompdf + PhpSpreadsheet
RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev unzip git \
    && docker-php-ext-install pdo_mysql zip gd mbstring xml intl bcmath \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Document root diarahkan ke folder public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Batas unggahan: lampiran maks 2 MB per file, beri ruang untuk beberapa file sekaligus
RUN { \
      echo 'upload_max_filesize=8M'; \
      echo 'post_max_size=32M'; \
      echo 'memory_limit=256M'; \
    } > /usr/local/etc/php/conf.d/tte.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
