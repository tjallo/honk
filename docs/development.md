# Development

Honk runs in Docker through Laravel Sail. Everything below runs through `./vendor/bin/sail`.

```bash
cp .env.example .env
composer install            # once, on the host, to get Sail
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
sh docker/garage/setup.sh   # creates the local file store
./vendor/bin/sail npm install && ./vendor/bin/sail npm run dev
```

The app is on `http://localhost:8080` (set `APP_PORT` otherwise). `./vendor/bin/sail artisan honk:user` creates a login; `db:seed --class=DemoSeeder` fills a demo account (`demo@example.com`, see the seeder for the password and two-factor secret).

Checks: see CONTRIBUTING.md. Helpful commands:

- `sail artisan typescript:transform` after changing a data class; `sail artisan wayfinder:generate --with-form` after changing routes.
- `sail artisan honk:check-reminders` runs the reminder check now.
- Garage (files) listens on port 3900; the queue worker is the `worker` service.
