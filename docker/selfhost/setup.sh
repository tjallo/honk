#!/bin/sh
# One-time setup for compose.selfhost.yaml: writes .env.selfhost with fresh secrets, starts Garage and
# creates the bucket, key and CORS rules. Safe to run again; it keeps an existing .env.selfhost.
set -eu
cd "$(dirname "$0")/../.."

random() { od -An -tx1 -N"$1" /dev/urandom | tr -d ' \n'; }

if [ ! -f .env.selfhost ]; then
    cp .env.selfhost.example .env.selfhost
    {
        echo "GARAGE_RPC_SECRET=$(random 32)"
        echo "AWS_ACCESS_KEY_ID=GK$(random 12)"
        echo "AWS_SECRET_ACCESS_KEY=$(random 32)"
    } >> .env.selfhost
    echo "Wrote .env.selfhost. Edit APP_URL and AWS_PUBLIC_ENDPOINT, then run this script again."
    exit 0
fi

set -a; . ./.env.selfhost; set +a
: "${APP_URL:?Set APP_URL in .env.selfhost}" "${AWS_PUBLIC_ENDPOINT:?Set AWS_PUBLIC_ENDPOINT in .env.selfhost}"

compose() { docker compose -f compose.selfhost.yaml "$@"; }
garage() { compose exec -T -e RUST_LOG=warn garage /garage "$@"; }

compose up -d garage
sleep 3
if garage status | grep -q 'NO ROLE ASSIGNED'; then
    node=$(garage node id -q | cut -d@ -f1)
    garage layout assign -z home -c 10G "$node"
    garage layout apply --version 1
fi

garage bucket info "$AWS_BUCKET" >/dev/null 2>&1 || garage bucket create "$AWS_BUCKET"
garage key info "$AWS_ACCESS_KEY_ID" >/dev/null 2>&1 || garage key import --yes -n honk "$AWS_ACCESS_KEY_ID" "$AWS_SECRET_ACCESS_KEY"
garage bucket allow --read --write --owner "$AWS_BUCKET" --key "$AWS_ACCESS_KEY_ID"

compose up -d
compose exec -T app php artisan honk:storage-cors
echo "Done. Create the first user with:  docker compose -f compose.selfhost.yaml exec app php artisan honk:user --admin"
