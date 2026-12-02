FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev \
 && docker-php-ext-install pdo pdo_pgsql mbstring && rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf \
 && sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
RUN printf '\n<Directory /var/www/html/public>\n AllowOverride All\n Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf
COPY . /var/www/html/
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint
RUN chmod +x /usr/local/bin/render-entrypoint && chown -R www-data:www-data /var/www/html
EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/render-entrypoint"]
CMD ["apache2-foreground"]
