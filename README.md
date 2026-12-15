# Honk

A tracker for your cars and motorcycles: fuel use, maintenance, costs, documents and reminders, in one place.

> **Pre-release.** Honk runs in production for its author, but it is new as an open-source project. The self-hosting stack, the admin area and Postgres support are only lightly tested, and the privacy and terms pages are drafts. Expect rough edges and read the [changelog](CHANGELOG.md) before upgrading.

## Features

- Fuel entries with consumption and cost per kilometre; odometer history
- Maintenance records and service intervals that tell you what is due, by distance or time
- Costs and recurring costs (insurance, road tax) with categories
- Documents with expiry reminders; photos, PDFs, audio and video attached to vehicles and records
- Reminders by email and in the app
- English and Dutch
- Open registration (optional), roles, storage limits and an admin area for running it for others
- Export all your data, delete your account completely

## Use it

Hosted: _the operator of your instance links it here_.

Self-host: Docker Compose, one env file. See [docs/self-hosting.md](docs/self-hosting.md).

## Develop

Laravel 13, Inertia, Svelte 5, TypeScript, Tailwind 4, Fortify, SQLite (or Postgres), Garage for files. See [docs/development.md](docs/development.md), [docs/architecture.md](docs/architecture.md) and [CONTRIBUTING.md](CONTRIBUTING.md). `CLAUDE.md` holds the coding rules; they were written for AI coding agents and apply to human contributors too.

## Privacy texts

The privacy and terms pages are drafts. Whoever runs a public instance must have them reviewed and set `OPERATOR_NAME`, `OPERATOR_EMAIL` and `OPERATOR_ADDRESS`.

## Licence

GNU Affero General Public License v3.0 or later, see [LICENSE](LICENSE) and [NOTICE.md](NOTICE.md). If you run a modified version for others, you must offer them your source.
