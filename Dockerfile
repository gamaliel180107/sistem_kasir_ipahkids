FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && printf '%s\n' 'DocumentRoot /var/www/html/public' \
       '<Directory /var/www/html/public>' '  Options -Indexes' \
       '  FallbackResource /index.php' '</Directory>' \
       'ServerTokens Prod' 'ServerSignature Off' \
       > /etc/apache2/conf-available/ipah-kids.conf \
    && a2enconf ipah-kids \
    && sed -i 's|DocumentRoot /var/www/html$|DocumentRoot /var/www/html/public|' \
       /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY app/ app/
COPY config/ config/
COPY database/schema_mysql.sql database/schema_mysql.sql
COPY public/ public/
COPY views/ views/
COPY railway/ railway/

RUN mkdir -p storage/printer_spool public/assets/images/products \
    && chown -R www-data:www-data storage public/assets/images/products

CMD ["sh", "railway/start.sh"]
