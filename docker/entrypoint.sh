#!/bin/sh
set -eu

# The storage and database volumes start empty on a new host.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

php artisan optimize

exec "$@"
