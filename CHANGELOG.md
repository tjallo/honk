# Changelog

All notable changes are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [semantic versioning](https://semver.org/).

## [Unreleased]

### Added

- Fuel grades belong to a fuel type, and every user starts with defaults for petrol, diesel and LPG (existing users get them through a migration; their own grades are kept). The fill-up form offers the grades that fit the vehicle's fuel.

- Cloudflare Turnstile on login and password reset requests as well as registration (the same two keys; off when they are not set). The widget asks for a fresh token after every submit.
- Rate limits: per address on login (20 a minute) and on reset requests and reset confirmations (10 an hour); per email on reset requests (3 an hour); per account on verification emails (5 an hour), the notification test mail (5 an hour), and on changing the password, profile or deleting the account (10 a minute).

### Changed

- Downloading your data is limited to once a day per account (it was three times an hour).

### Removed

- The Home Assistant webhook notification channel. Email and in-app reminders stay; external channels return later.

## [1.0.0]

### Added

- Vehicles (cars and motorcycles), fuel entries with consumption, odometer readings, maintenance records and service intervals.
- Costs and recurring costs, with categories and per-kilometre statistics.
- Documents with expiry reminders; photos, PDFs, audio and video attached to vehicles and records, uploaded straight to S3-compatible storage, with image optimisation and thumbnails.
- Reminders by email and in the app.
- English and Dutch.
- Open registration (off by default) with email verification, optional two-factor authentication, abuse protection and a Turnstile option.
- Per-user limits for vehicles, documents, file sizes and storage.
- Admin area: users, suspension, quotas, audit log and instance overview.
- Data export, full account deletion, privacy and terms pages (drafts for the operator to review).
- Self-hosting with Docker Compose, optional Postgres, `/health` endpoint and backup script.
