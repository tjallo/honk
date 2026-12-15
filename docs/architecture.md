# Architecture

Laravel 13 with Inertia and Svelte 5. SQLite by default, Postgres supported. Files in an S3-compatible store (Garage).

- **Modules** in `app/Modules/{Vehicles,Ledger,Documents,Reminders}`: models, controllers, requests and data classes per area. Plain CRUD lives in controllers; an Action class is used only when a write touches several tables or is reused.
- **Pages** are Svelte files in `resources/js/pages`; props are `spatie/laravel-data` classes converted to TypeScript types (`artisan typescript:transform`). Routes are typed through Wayfinder.
- **Uploads**: the browser asks the app for a multipart upload, sends the parts straight to the store with presigned URLs, then tells the app it is complete. A queued job optimises images and makes thumbnails. The app never handles file bytes.
- **Queues and schedule**: `queue:work` runs jobs (thumbnails, mail, deleting objects, per-user reminder checks); `schedule:work` runs the hourly reminder dispatch, daily clean-ups and recurring expense generation.
- **Isolation**: every record belongs to a user, controllers check ownership, and `tests/Feature/IsolationTest.php` proves that one user cannot reach another's data through any route.
- **Limits** (`config/honk.php`): vehicle and document counts, per-kind file sizes, a storage quota per user (admins can override), upload and request rate limits.
- **Roles**: `user` and `admin`. Admins get the `/admin` area (404 for everyone else), must use two-factor authentication, and their actions are logged.
- **Translations**: English is the source text; `lang/nl.json` and `lang/{en,nl}/*.php` hold the Dutch. See [translations.md](translations.md).
