# Running a public Honk instance

Self-hosting for yourself only needs `compose.prod.yml` and the README. This page is for operators with many users.

## Mail

Verification and password-reset mail is queued. Set `MAIL_MAILER` (`smtp`, `ses` or `log`), `MAIL_FROM_ADDRESS` on a domain you control, and publish SPF, DKIM and DMARC records for it. Replies go to `OPERATOR_EMAIL`. Set `QUEUE_MAIL=mail` and `QUEUE_UPLOADS=uploads` and run the worker with `--queue=mail,default,uploads` (`compose.hosted.yml` does both), so a slow video thumbnail never delays a verification email.

## Postgres

`compose.hosted.yml` adds Postgres and the queue settings. To move an existing SQLite instance: stop writes (`php artisan down`), copy `database.sqlite`, start the hosted stack so that migrations create the empty schema, run `php artisan honk:import-sqlite /path/to/database.sqlite`, check the counts it prints, then `php artisan up`. The command refuses to run when the target already has users. SQLite stays the default; for a busy SQLite instance set `DB_JOURNAL_MODE=WAL` and `DB_SYNCHRONOUS=NORMAL`.

## Files and CORS

Browsers send files straight to the object store (`AWS_PUBLIC_ENDPOINT`). Give it a public hostname with TLS and run `php artisan honk:storage-cors` once so that the app's `APP_URL` may `PUT`, `GET` and `HEAD` there and read the `ETag` header. Keep the bucket private; access is by 5 minute presigned links. Behind Cloudflare, do not proxy the files hostname (upload size limits). Request bodies to the app itself are small: files do not pass through it, and FrankenPHP's defaults apply.

## Headers

Every page sends `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` and a Content-Security-Policy. The policy is report-only until `CSP_MODE=enforce` is set: browse every page with the browser console open, fix anything the policy would block, then enforce. HSTS belongs on the reverse proxy (`Strict-Transport-Security: max-age=31536000`). In production set `SESSION_SECURE_COOKIE=true` and `APP_DEBUG=false`.

## Limits

Per-user and per-IP limits are in `config/honk.php` (`LIMIT_*` variables): vehicles, documents, storage, file sizes, uploads per hour and requests per minute.

## Backups and restore

`scripts/backup.sh` dumps the database daily (30 daily, 12 monthly copies) and pings `BACKUP_PING_URL` on success; copy the folder off the machine. Garage data needs its own replication or periodic `rclone sync` elsewhere. To restore, stop the app and worker, load the dump (`gunzip -c file.sql.gz | docker compose exec -T postgres psql -U honk honk` into an empty database, or copy the SQLite file back) and start them. Practise a restore into a scratch database before you need it, and write down the date.

## Monitoring

`/up` is the container health check. `/health` also checks the database, cache and the age of the oldest queued job, and answers `{"status":"error"}` with 503 on any failure. Point an uptime monitor at it. Logs go to stderr; set `LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter` for JSON. The admin overview shows failed jobs and unfinished uploads.

## Staging

`compose.staging.yml` is an overlay for a second instance with open registration and a throwaway database. Deploy branch builds there first.
