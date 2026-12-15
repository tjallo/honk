#!/bin/sh
# Deploys the stack in compose.prod.yml (or $COMPOSE_FILE) with the steps from SPEC M8.
# Set PULL=0 to use a locally built image.
set -eu

compose() { docker compose -f "${COMPOSE_FILE:-compose.prod.yml}" "$@"; }

secret=$(php -r 'echo bin2hex(random_bytes(16));' 2>/dev/null || od -An -tx1 -N16 /dev/urandom | tr -d ' \n')

# Nothing to take down on the first deploy.
if [ -n "$(compose ps --quiet --status running app)" ]; then
    compose exec -T app php artisan down --secret="$secret"
    echo "Maintenance bypass: /$secret"
fi

if [ "${PULL:-1}" = 1 ]; then
    compose pull app scheduler
fi
compose up --detach --wait
compose exec -T app php artisan migrate --force
compose exec -T app php artisan up
