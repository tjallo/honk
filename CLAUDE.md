# CLAUDE.md — Honk

Honk is a vehicle tracker (cars and motorcycles now; other fuel-powered land vehicles and electric later). It runs as a public hosted service with open registration and is also open source. **`.plan/README.md` is the source of truth** for the roadmap: read it before starting any phase.

## 1. Keep it simple (rule #1)

Build only what the current milestone asks for. No abstractions for imagined future needs; duplicating code up to three times is fine before extracting. Prefer finished and working over perfect. Tests are bounded and outcome-focused. When in doubt, choose the boring, obvious solution.

Perfection is the enemy of good enough.

## 2. Stack

Laravel 13 (PHP) + official Svelte starter kit: Svelte 5, Inertia, TypeScript, Tailwind v4, shadcn-svelte. Fortify auth. SQLite. Sail for everything in dev.

Already approved packages: `spatie/laravel-data`, `spatie/laravel-typescript-transformer`, `league/flysystem-aws-s3-v3`. **Ask before adding any other Composer or npm package.**

## 3. Backend

- Every PHP file: `declare(strict_types=1);`
- Classes are `final` by default; use `readonly` properties wherever possible.
- Full parameter, return and property types. Avoid `mixed`.
- Plain CRUD lives in the controller, validated by a Form Request.
- Use an **Action** class (one `handle()` method, DB transaction) only when a write touches several tables or is reused. The current list is in `.plan/README.md` (section 5); don't add more without a reason.
- No services, no repositories. Eloquent models stay slim: relations, casts, scopes.
- Inertia page props are `laravel-data` objects. Regenerate the TS types after changing them.
- Money is whole cents (`int`). Never use floats for money.

## 4. Frontend

- TypeScript in strict mode, no `any`.
- Svelte 5 runes only (`$state`, `$derived`, `$props`). No `$:` and no `export let`.
- UI comes only from `$lib/components/ui` (shadcn-svelte). Add components with the shadcn-svelte CLI; never hand-write a replacement.
- No custom CSS: Tailwind utilities only.
- Use Wayfinder for routes; no hardcoded URLs.
- Every page works on a phone (~390px) and on desktop (~1280px).

## 5. Tests

Pest. Bounded and outcome-focused:
- One feature test per route: it works, and it rejects bad input.
- Unit tests only for the pure math: fuel consumption, recurring dates and lifetime stats.
- One small arch test file: strict types, no `dd`/`dump`/`ray`.
- No coverage target. Don't test the framework.
- Adding a route with an id in the URL or body? Add it to `isolationCases()` in `tests/Feature/IsolationTest.php`; a test fails if you forget.

## 6. Workflow

- Before a phase, read its file in `.plan/` and check your plan against it.
- Commit after every green step, using conventional commits (`feat(vehicles): add archive`).
- Production has real data: only add new migrations, never edit an existing one.
- Tick the goalpost checkboxes in the phase file when done.
- When the plan doesn't say: pick the simplest option and mention it in the commit message.

## 7. Style

- Code, comments and commits are in English. UI text is English and Dutch: wrap it in `__()`/`trans_choice()` (PHP) or `t()`/`tc()`/`msg()` from `$lib/i18n` (Svelte), and add the Dutch to `lang/nl.json`.
- Keep comments to a minimum. Only explain *why*, never *what*.
- Use PHPDoc only where native types can't express something (array shapes, generics).

## 8. Definition of done

A task is only done when all of these pass **inside Sail**:

```bash
./vendor/bin/sail test
./vendor/bin/sail bin phpstan analyse        # level max, no baseline
./vendor/bin/sail bin pint --test
./vendor/bin/sail npm run check              # svelte-check — add the script if the kit lacks it
./vendor/bin/sail npm run lint               # the kit's lint script
./vendor/bin/sail npm run build
```

Don't call a task done, or move to the next milestone, until all of them are green.
