#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

until nc -z "${DB_HOST:-db}" "${DB_PORT:-3306}"; do
    echo "Waiting for database at ${DB_HOST:-db}:${DB_PORT:-3306}..."
    sleep 2
done

php artisan migrate --force
php artisan db:seed --force

exec "$@"
