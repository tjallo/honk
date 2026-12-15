#!/usr/bin/env bash
# Prepares the local Garage: cluster layout, bucket, key and CORS. Safe to run again.
set -euo pipefail
cd "$(dirname "$0")/../.."

export WWWUSER="${WWWUSER:-$(id -u)}" WWWGROUP="${WWWGROUP:-$(id -g)}"

setting() { grep -E "^$1=" .env | cut -d= -f2- | tr -d '"'; }
garage() { docker compose exec -T -e RUST_LOG=warn garage /garage "$@"; }

key=$(setting AWS_ACCESS_KEY_ID)
secret=$(setting AWS_SECRET_ACCESS_KEY)
bucket=$(setting AWS_BUCKET)
[[ -n $key && -n $secret && -n $bucket ]] || { echo 'Copy the AWS_* lines from .env.example to .env first.' >&2; exit 1; }

if garage status | grep -q 'NO ROLE ASSIGNED'; then
    node=$(garage node id -q | cut -d@ -f1)
    garage layout assign -z dev -c 1G "$node"
    garage layout apply --version 1
fi

garage bucket info "$bucket" >/dev/null 2>&1 || garage bucket create "$bucket"
garage key info "$key" >/dev/null 2>&1 || garage key import --yes -n honk-dev "$key" "$secret"
# Owner is only needed to set CORS; this key exists on development machines only.
garage bucket allow --read --write --owner "$bucket" --key "$key"

docker compose exec -T -u sail laravel.test php artisan tinker --execute '
    Storage::disk("s3")->getClient()->putBucketCors([
        "Bucket" => config("filesystems.disks.s3.bucket"),
        "CORSConfiguration" => ["CORSRules" => [[
            "AllowedOrigins" => [config("app.url")],
            "AllowedMethods" => ["GET", "HEAD", "PUT"],
            "AllowedHeaders" => ["*"],
            "ExposeHeaders" => ["ETag"],
            "MaxAgeSeconds" => 3600,
        ]]],
    ]);
'
echo "Garage is ready: bucket $bucket, CORS for $(setting APP_URL)."
