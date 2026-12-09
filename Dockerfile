FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli

# Aumentar el límite de subida para permitir videos pesados (100 MB)
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 110M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini

# Copiar código y apuntar Apache a /var/www/html/www
COPY . /var/www/html
RUN sed -i 's|/var/www/html|/var/www/html/www|g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
    && mkdir -p /var/www/html/www/img \
    && chown -R www-data:www-data /var/www/html/www/img

# Ajustar puerto de Apache al PORT que asigna Railway (80 por defecto en local) y arrancar
CMD sh -c 'PORT=${PORT:-80}; sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf; sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground'