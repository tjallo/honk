#!/bin/sh
# Backs up the database (Postgres or SQLite) to a compressed file, keeps 30 daily and 12 monthly copies
# and pings BACKUP_PING_URL when it succeeded. Run from cron or a systemd timer on the host.
#   BACKUP_DIR=/srv/backups/honk COMPOSE="docker compose -f compose.prod.yml -f compose.hosted.yml" sh scripts/backup.sh
# Copy BACKUP_DIR to another machine or bucket; a backup on the same disk is not a backup.
set -eu

dir=${BACKUP_DIR:?Set BACKUP_DIR}
compose=${COMPOSE:-docker compose -f compose.prod.yml}
stamp=$(date +%Y%m%d-%H%M%S)
mkdir -p "$dir/daily" "$dir/monthly"

if $compose ps --services | grep -qx postgres; then
    $compose exec -T postgres pg_dump -U honk honk | gzip > "$dir/daily/honk-$stamp.sql.gz"
else
    $compose exec -T app sh -c 'sqlite3 "$DB_DATABASE" ".backup /tmp/honk-backup.sqlite" && cat /tmp/honk-backup.sqlite && rm /tmp/honk-backup.sqlite' | gzip > "$dir/daily/honk-$stamp.sqlite.gz"
fi

# The first backup of a month is also kept as a monthly copy.
month=$(date +%Y%m)
ls "$dir/monthly" | grep -q "^honk-$month" || cp "$dir/daily/$(ls "$dir/daily" | tail -n 1)" "$dir/monthly/honk-$stamp-$(ls "$dir/daily" | tail -n 1 | sed 's/.*\.\(sql\|sqlite\)\.gz/\1.gz/')"

ls -1 "$dir/daily" | head -n -30 | while read -r old; do rm -f "$dir/daily/$old"; done
ls -1 "$dir/monthly" | head -n -12 | while read -r old; do rm -f "$dir/monthly/$old"; done

[ -z "${BACKUP_PING_URL:-}" ] || curl -fsS --retry 3 "$BACKUP_PING_URL" >/dev/null
