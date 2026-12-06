#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="$(php artisan key:generate --show --no-ansi)"
fi

php artisan storage:link --force || true
php artisan migrate --force
if [ "${APP_ENV:-local}" = "local" ]; then
    php artisan db:seed --force
fi
exec php artisan serve --host=0.0.0.0 --port=8000
