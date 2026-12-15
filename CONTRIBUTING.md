# Contributing

Thanks for helping. Read `CLAUDE.md` first: it holds the rules (simple code, strict types, small controllers, outcome-focused tests). It is written for AI coding agents, and applies to people too.

## Set up

Development runs in Docker with Laravel Sail; see [docs/development.md](docs/development.md).

## Before you open a pull request

Everything below must pass:

```bash
./vendor/bin/sail test
./vendor/bin/sail bin phpstan analyse
./vendor/bin/sail bin pint --test
./vendor/bin/sail npm run check
./vendor/bin/sail npm run lint
./vendor/bin/sail npm run build
```

- Use conventional commits (`feat(vehicles): add archive`, `fix(auth): ...`).
- All user-facing text is translated: `__()` / `t()` plus the Dutch line in `lang/nl.json`. A test fails when one is missing. To add a language, see [docs/translations.md](docs/translations.md).
- Migrations only ever add: never edit one that has been released.
- Honk is released and follows semantic versioning: no breaking changes in `1.x`. Existing environment variables keep their meaning, existing routes and the export format keep working, and upgrades must run on existing data without manual steps. Something that has to break waits for `2.0.0`; deprecate it in the changelog first.
- A route with an id in the URL goes into `isolationCases()` in `tests/Feature/IsolationTest.php`, so that users can never reach each other's data.
- Keep pull requests small and say what you tested. Add screenshots for UI changes (phone and desktop).

## Releasing

Maintainers: add a `## [x.y.z]` section to `CHANGELOG.md`, then tag that commit on `main` with `x.y.z` (or `vx.y.z`) and push the tag. The pipeline runs the checks, builds the `amd64` image (`x.y.z` and `latest` on GHCR) and creates the GitHub release from the changelog section, or from the generated notes when there is none.

## Security

Report vulnerabilities privately, see [SECURITY.md](SECURITY.md).
