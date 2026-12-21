#!/usr/bin/env bash
set -e

cd /var/www/html

if [ ! -f .env ]; then
    touch .env
fi

if [ -z "${APP_KEY}" ] && ! grep -q "^APP_KEY=base64:" .env; then
    echo "APP_KEY=" >> .env
    php artisan key:generate --force
fi

if [ -z "${JWT_SECRET}" ] && ! grep -qE "^JWT_SECRET=.+" .env; then
    php artisan jwt:secret --force
fi

if [ "${DB_CONNECTION}" = "mysql" ]; then
    echo "Waiting for MySQL at ${DB_HOST:-mysql}:${DB_PORT:-3306}..."
    until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: 3306) . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
        sleep 2
    done
    echo "MySQL is ready."
elif [ "${DB_CONNECTION}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

exec "$@"
