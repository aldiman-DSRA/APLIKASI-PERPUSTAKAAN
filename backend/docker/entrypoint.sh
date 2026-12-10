#!/bin/sh
set -eu

cd /var/www/html

php artisan package:discover --ansi
php artisan migrate --force --no-interaction
php artisan config:cache
php artisan view:cache

exec apache2-foreground
