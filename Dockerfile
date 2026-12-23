FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql && a2enmod headers
COPY . /opt/oilpixels
RUN sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /opt/oilpixels/public!' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /opt/oilpixels/public>\nOptions -Indexes\nAllowOverride None\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/oilpixels.conf \
 && a2enconf oilpixels && chown -R www-data:www-data /opt/oilpixels/storage && chmod 700 /opt/oilpixels/storage
