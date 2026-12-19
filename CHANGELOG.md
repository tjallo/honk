# Changelog

All notable changes are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [semantic versioning](https://semver.org/).

## [Unreleased]

## [1.4.1] - 2026-12-19

### Fixed

- The vehicle's menu no longer wraps and centres its entries, and the CSV import page has a proper upload area with drag and drop.

## [1.4.0] - 2026-12-19

### Added

- Import fill-ups from a CSV file, with a preview and editable column mapping.
- Honk can be installed on a phone's home screen, with a shortcut to log a fill-up.
- The landing, privacy and terms pages are rendered on the server. The image now contains Node and runs it next to the web server; set `INERTIA_SSR_ENABLED=false` to turn it off.
- Search engine and link preview support: descriptions and preview tags on the public pages, a sitemap, and `noindex` on everything else.
- Admins can invite a user by email, also while registration is closed. The link is valid for 7 days.
- Deleting a user in the admin area now requires a reason. It is kept in the activity log and emailed to the user.
- A pending invitation can be revoked, which sends no email.

## [1.3.1] - 2026-12-16

### Changed

- Updated the front-end build tooling: `vite-plus` 1.10.0 (with its matching `vite` core) and the Rollup platform binaries 4.70.2.

## [1.3.0] - 2026-12-16

### Fixed

- Downloading your data after confirming your password ended in "All Inertia requests must receive a valid Inertia response" and showed the JSON on screen. The Export page now asks for your password before it opens, so the download button is an ordinary link, and when the confirmation has expired by the time you click, the browser is sent to the download instead of the form.

## [1.2.1] - 2026-12-15

### Added

- A language switcher (English / Nederlands) in the footer of every public page, remembered in a cookie, so it also works before you log in and overrides the browser language.
- A "Language" choice in the user menu when you are logged in (saved on your account, as the setting on the Region page).

### Fixed

- The Turnstile widget did not load when you went from the home page to the login or register page without reloading: the browser kept the stricter policy of the first page. The Cloudflare origin is now allowed on every page when Turnstile is on.
- The Turnstile widget loads once and is centred in the form.
- The "Report a problem" and "Source code" links under the settings menu look like links and are set apart from the version.

## [1.2.0] - 2026-12-15

### Added

- "Source code" and "Report a problem" links in the footer of the public pages and under the settings menu, and a pointer to the issue tracker on the privacy and terms pages (personal data still goes by email). The link target is `HONK_REPOSITORY_URL`; leave it empty to hide the links.
- Bug report and feature request issue forms ask for the version and browser; the issue chooser points security problems to GitHub's private reporting.

### Changed

- Honk is no longer marked as pre-release. From here on `1.x` has no breaking changes (see CONTRIBUTING.md).
- Dependabot groups minor and patch updates, runs on Mondays, uses conventional commit prefixes, and security updates are on. Updates arrive as pull requests into `main` that must pass the checks and be approved.

## [1.1.0] - 2026-12-15

### Added

- The privacy policy and terms of use (English and Dutch) are linked in the settings menu.
- The privacy policy explains the optional Cloudflare Turnstile bot check and what happens after a data breach.
- `docs/security-incidents.md`: a short checklist for operators who have to handle a data breach.

### Changed

- Release images are built for `amd64` only.

## [1.0.0] - 2026-12-15

First release.

### Added

- Vehicles (cars and motorcycles), fuel entries with consumption, odometer readings, maintenance records and service intervals.
- Fuel grades per fuel type (E10, B7, ...): every user starts with defaults for petrol, diesel and LPG and can add their own, and the fill-up form offers the grades that fit the vehicle's fuel.
- Costs and recurring costs, with categories and per-kilometre statistics.
- Documents with expiry reminders; photos, PDFs, audio and video attached to vehicles and records, uploaded straight to S3-compatible storage. Photos are downscaled, rotated, stripped of metadata (location included) and given thumbnails.
- Reminders by email and in the app.
- English and Dutch; timezone and currency per user.
- Open registration (off by default) with email verification, two-factor authentication (always for admins, optional or required for everyone else), a honeypot and timing check, and Cloudflare Turnstile on registration, login and password reset requests (off unless both keys are set).
- Rate limits: per address on login and on password reset requests, per email on reset requests, per account on verification mails, the notification test mail, and on changing the password, the profile or deleting the account.
- Per-user limits for vehicles, documents, file sizes and storage.
- Admin area: users, suspension, quotas, audit log and instance overview.
- Data export (once a day), full account deletion, privacy and terms pages (drafts for the operator to review).
- The running version is shown under the settings menu.
- Self-hosting with Docker Compose, SQLite or Postgres (the container only prepares the SQLite file when SQLite is in use), a `/health` endpoint and a backup script.
