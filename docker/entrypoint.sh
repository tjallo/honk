#!/bin/sh
set -eu

# The storage and database volumes start empty on a new host.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
fi

php artisan optimize

# Next to the web server only. If it is down, pages are rendered in the browser as before.
if [ "$1" = "frankenphp" ] && [ "${INERTIA_SSR_ENABLED:-true}" = "true" ] && [ -f bootstrap/ssr/app.js ]; then
    (while true; do node bootstrap/ssr/app.js || true; sleep 5; done) &
fi

exec "$@"
