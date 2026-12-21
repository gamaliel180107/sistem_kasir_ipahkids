#!/bin/sh
set -eu

port=${PORT:-8080}
printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf

php railway/setup.php
exec apache2-foreground
