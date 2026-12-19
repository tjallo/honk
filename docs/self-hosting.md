# Self-hosting Honk

For people comfortable with Docker and a reverse proxy. You need a Linux machine with Docker Compose, a domain name for Honk (for example `honk.example.com`) and one for the files (`files.example.com`), and TLS for both through any reverse proxy.

## Install

```bash
git clone <this repository> honk && cd honk
docker compose -f compose.selfhost.yaml build app     # or set HONK_IMAGE to a published image
sh docker/selfhost/setup.sh                            # writes .env.selfhost with fresh secrets
```

Edit `.env.selfhost`: set `APP_URL`, `AWS_PUBLIC_ENDPOINT`, `APP_KEY` (command in the file), and your mail settings. Then run the setup script again. It starts the stack, creates the file bucket and its CORS rules.

```bash
sh docker/selfhost/setup.sh
docker compose -f compose.selfhost.yaml exec app php artisan honk:user --admin
```

## Reverse proxy

Point your proxy at `127.0.0.1:8080` (Honk) and `127.0.0.1:3900` (files). With Caddy:

```
honk.example.com {
    reverse_proxy 127.0.0.1:8080
}
files.example.com {
    reverse_proxy 127.0.0.1:3900
}
```

Browsers upload files straight to the files address, so it must be reachable from them over HTTPS.

## Server-side rendering

The app container also runs a small Node process that renders the landing, privacy and terms pages for search engines. Set `INERTIA_SSR_ENABLED=false` to turn it off.

## Upgrade

```bash
git pull && docker compose -f compose.selfhost.yaml build app && docker compose -f compose.selfhost.yaml up -d
```

Migrations run when the app container starts. If you use a published image: `docker compose pull && docker compose up -d`.

## Backup

Back up the `database` and `storage` volumes and the `garage-data` and `garage-meta` volumes, or use `scripts/backup.sh` for the database (see [hosting.md](hosting.md)). Keep `.env.selfhost`: losing `APP_KEY` makes stored two-factor secrets unreadable.

## Postgres

Set the `DB_*` lines in `.env.selfhost`, start with `--profile postgres` and set `DB_PASSWORD`. To move existing SQLite data, see [hosting.md](hosting.md).

## Mail

`MAIL_MAILER=log` writes mails to the container log (try the app first). For real mail use `smtp` or `ses`; see [hosting.md](hosting.md).

## Troubleshooting

- `docker compose -f compose.selfhost.yaml logs app worker` shows errors.
- Uploads fail: check CORS (`php artisan honk:storage-cors`) and that `AWS_PUBLIC_ENDPOINT` opens in a browser over HTTPS.
- No reminders: the `scheduler` and `worker` services must be running, and reminders go out at 19:00 Amsterdam time.
- `/up` and `/health` show whether the app is alive.
