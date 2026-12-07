# Pinnit project instructions

## Project identity and scope

- This is the new Pinnit WordPress plugin repository; the old `gd-mylist` repository is a read-only reference.
- Read `planning/README.md` and the current phase document before making project changes.
- The WordPress.org slug `pinnit` is provisional until it is shown and confirmed during ZIP submission. Use `pinnit` as the development text domain for now.
- v1 targets single-site WordPress 6.6+ and PHP 8.3+. Use GPL-2.0-or-later, subject to the planned rights/provenance review for any reused code or assets.

## Package manager

- Use pnpm only for JavaScript dependencies and scripts. Do not use npm or Yarn.
- Keep `packageManager` pinned in `package.json`, commit `pnpm-lock.yaml` when dependencies are added, and use frozen-lockfile installs in CI.
- GitHub Dependabot labels pnpm updates with its `npm` ecosystem identifier; this is configuration syntax only. Run Pinnit package commands with pnpm.
- Keep pnpm's install-script allowlist narrow. `fs-ext-extra-prebuilt` is currently approved because `@wordpress/env` uses it for file locking and it prefers a platform prebuilt binary.

## Implementation conventions

- Follow WordPress APIs, hooks, localization, escaping, capability checks, and compatibility conventions.
- Keep PHP integration and persistence in `includes/`; keep interactive React sources in `src/` and production assets in `build/`.
- Optional guest lists use a server-validated identity. Shared lists are read-only. Migration is user-initiated; migrate a guest list only when the current browser presents its matching legacy cookie. Do not bulk import guest lists.
- Deactivation preserves data. Permanent deletion is an explicit uninstall choice.
- Do not copy generated output, credentials, or Git history from the legacy repository.

## Verification

- Do not claim a test, build, or compatibility check passed unless it was run in the current task.
- The local host has no PHP CLI. `pnpm lint:php` checks PHP syntax through the wp-env containers (start them with `pnpm env:start` when the host PHP is missing).
- Run the PHP test suite with `pnpm test:php` (WP 6.6.2 / PHP 8.3 / MariaDB 10.11 inside wp-env; `vendor/` must be installed first).
- Run PHP coding standards with `pnpm lint:php:standards` (both PHPCS rulesets through the `composer:2` Docker image; install dev dependencies first with `docker run --rm -v "$PWD:/app" -w /app composer:2 composer install`).
- Run the JS test suite with `pnpm test:js` (Vitest, jsdom — no containers needed). `pnpm build` produces `build/*.js` + generated asset metadata consumed by the PHP enqueuers; React sources live in `src/` and may use JSX (`.jsx`).
- `pnpm lint:js` is a syntax check only; `pnpm lint:js:wp` runs the WordPress ESLint rules over `src/` and `tests/js/`.
- Run the browser e2e suite with `pnpm test:e2e` (Playwright, chromium; needs `pnpm env:start` first — it creates fixtures on the dev site and an admin session in `tests/e2e/.auth/`). `tests/e2e/perf-measure.mjs` is a manual measurement script, not part of the suite.
- pnpm's install-script allowlist is `allowBuilds` in `pnpm-workspace.yaml` (pnpm 12 ignores the `package.json` `pnpm` field for this); keep it narrow.
- CI mirrors the same commands with `setup-php` and wp-env; see `.github/workflows/ci.yml`.
