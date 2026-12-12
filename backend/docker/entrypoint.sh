#!/bin/sh
set -eu

cd /var/www/html

PORT="${PORT:-10000}"
export PORT

# Railway/hosting platforms may inject PORT; keep Apache in sync.
sed -ri "s/^Listen .+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

echo "[sipustaka] Starting container (PORT=${PORT}, APP_ENV=${APP_ENV:-unset}, DB_CONNECTION=${DB_CONNECTION:-unset})"

if [ -z "${APP_KEY:-}" ]; then
    echo "[sipustaka] ERROR: APP_KEY is empty. Set APP_KEY (php artisan key:generate --show) in Railway Variables." >&2
    exit 1
fi

php artisan package:discover --ansi
php artisan config:cache
php artisan migrate --force --no-interaction

if [ "${SIPUSTAKA_SEED_DATA:-false}" = "true" ]; then
    php artisan db:seed --class=ProductionSeeder --force --no-interaction
fi

php artisan storage:link --force || true
php artisan view:cache

# Some base-image updates leave multiple Apache MPMs enabled. Apache requires exactly one.
for mpm in mpm_event mpm_worker; do
    if [ -e "/etc/apache2/mods-enabled/${mpm}.load" ]; then
        a2dismod "$mpm"
    fi
done
a2enmod mpm_prefork

exec apache2-foreground
