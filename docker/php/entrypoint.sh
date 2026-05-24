#!/bin/sh
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "" ]; then
  php artisan key:generate --force 2>/dev/null || true
fi

php artisan storage:link --force 2>/dev/null || true
php artisan migrate --force
php artisan db:seed --force 2>/dev/null || true

exec "$@"
