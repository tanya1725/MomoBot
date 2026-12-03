#!/usr/bin/env bash
set -e

php artisan config:clear
php artisan migrate --force
php artisan view:cache
php artisan route:cache

sed -i "s/Listen 80/Listen ${PORT:-10000}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT:-10000}/g" /etc/apache2/sites-available/000-default.conf
apache2-foreground
