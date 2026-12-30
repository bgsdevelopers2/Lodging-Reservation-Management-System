FROM php:8.2-apache

# Verify cURL extension is already built into php:8.2-apache (no redundant apt-get/install)
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'curl extension missing' . PHP_EOL); exit(1); }" \
    && printf "output_buffering = 4096\nexpose_php = Off\n" > /usr/local/etc/php/conf.d/app.ini

# Enable Apache rewrite and headers modules and AllowOverride All
RUN a2enmod rewrite headers \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/about.html /var/www/html/privacy_policy.html \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 80

CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
