#!/usr/bin/env bash
set -e

export APP_DEBUG=false
export APP_ENV=production
export APP_KEY='base64:G6iFS5ncWnj3acCI5OR14/oMQ9I4L5w64oLW9aYR31c='
mkdir -p /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache /var/www/html/storage/logs /var/www/html/bootstrap/cache /var/www/html/database
touch /var/www/html/storage/logs/laravel.log
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database
chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database
php artisan config:clear
php artisan migrate --force
php artisan view:cache
php artisan route:clear
php artisan route:cache

sed -i "s/Listen 80/Listen ${PORT:-10000}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT:-10000}/g" /etc/apache2/sites-available/000-default.conf
apache2-foreground
