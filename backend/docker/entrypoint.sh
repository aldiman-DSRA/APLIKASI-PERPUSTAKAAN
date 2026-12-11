#!/bin/sh
set -eu

cd /var/www/html

php artisan package:discover --ansi
php artisan config:cache
php artisan migrate --force --no-interaction

if [ "${SIPUSTAKA_SEED_DATA:-false}" = "true" ]; then
    php artisan db:seed --class=ProductionSeeder --force --no-interaction
fi

php artisan storage:link
php artisan view:cache

# Some base-image updates leave multiple Apache MPMs enabled. Apache requires exactly one.
for mpm in mpm_event mpm_worker; do
    if [ -e "/etc/apache2/mods-enabled/${mpm}.load" ]; then
        a2dismod "$mpm"
    fi
done
a2enmod mpm_prefork

exec apache2-foreground
