FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Aumentar el límite de subida para permitir videos pesados (100 MB)
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 110M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini