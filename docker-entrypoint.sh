#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-database/database.sqlite}"
    if [ "$DB_FILE" != ":memory:" ]; then
        case "$DB_FILE" in
            /*) ;;
            *) DB_FILE="/var/www/html/$DB_FILE" ;;
        esac

        mkdir -p "$(dirname "$DB_FILE")"
        touch "$DB_FILE"
        chown www-data:www-data "$DB_FILE"
        chmod ug+rw "$DB_FILE"
    fi
fi

gosu www-data php artisan migrate --force

USER_COUNT=$(gosu www-data php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo Illuminate\Support\Facades\DB::table("users")->count();
')

if [ "$USER_COUNT" -eq 0 ]; then
    gosu www-data php artisan db:seed --force
fi

if [ "$#" -eq 0 ] || [ "$1" = "serve" ]; then
    set -- php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
fi

exec gosu www-data "$@"
