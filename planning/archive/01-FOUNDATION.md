# Phase 1 — Secure foundation and data model

## Prerequisites

Phase 0 exit criteria are met. All implementation happens in the clean Pinnit repository.

## Tasks

- [x] Define threat model for authenticated owners, guests, shared read-only lists, administrators, and multisite if supported.
- [x] Establish namespaced PHP structure for bootstrap, settings, identity, persistence, migrations, and shared services; guard executable PHP entry points.
- [x] Implement versioned, repeatable schema installation/migrations with WordPress charset/collation. Decide custom table versus another model using the documented access patterns.
- [x] Preserve data on deactivation. Put any permanent cleanup behind deliberate uninstall behavior and the documented retention choice.
- [x] Design owner identity so mutations derive the authenticated owner server-side. Bind guest writes to an unguessable server-validated token. Shared-list access is read-only.
- [x] Specify and implement validation, sanitization, escaping, prepared queries, capability checks, and structured errors at trust boundaries.
- [x] Implement explicit migration from legacy table/options only after user initiation. Validate source schema; handle duplicates; make retries safe; preserve source data on failure; record completion.
- [x] Add unit/integration coverage for fresh install, upgrade, repeat migration, malformed legacy data, duplicate records, deactivation retention, uninstall, ownership, and guest identity.
- [x] Establish dependency/build tooling with pnpm and `pnpm-lock.yaml`. Prefer `@wordpress/scripts` if it fits Phase 0's compatibility decision; pin pnpm in `package.json`, use frozen-lockfile installs in CI, and remove unused legacy packages only after source/license review.

## Exit criteria

- [x] Security boundaries are enforced in the data/API layer, not only UI.
- [x] Migrations are repeatable and non-destructive on failure; deactivation retains data.
- [x] Schema, identity, lifecycle, multisite, and migration decisions are documented and tested.
- [x] Clean install, upgrade, and partial migration failure/retry scenarios have automated coverage; a failed migration preserves source rows and resumes from the failed row.
- [x] CI supports the agreed minimum and current WordPress/PHP matrix; dependency and license checks run.

## Evidence (recorded 2026-12-06)

- Design docs: `docs/threat-model.md` (owner/guest/share/admin boundaries, multisite posture) and `docs/data-model.md` (custom tables `{prefix}pinnit_items` / `{prefix}pinnit_shares`, schema version option `pinnit_schema_version`).
- Bootstrap `pinnit.php` v0.2.0: guarded constants, activation → `Schema::install()`, no-op deactivation, direct-access guards on executable PHP entry points (`pinnit.php`, `uninstall.php`).
- Identity: owner derived server-side (`get_current_user_id()`); guests hold an opaque 32-byte cookie token (`pinnit_guest_token`, HttpOnly/Secure/SameSite=Lax) whose SHA-256 hash is the only stored reference; shared lists resolve to read-only owners (`Owner::is_read_only()`).
- Repository/queries: all table names and values go through `$wpdb->prepare` (including `%i` placeholders); structured `WP_Error` codes with HTTP status data; post-type allowlist enforced at the data layer.
- Migration: user-initiated only (WP-CLI `wp pinnit migrate-legacy` imports authenticated-user rows in Phase 1; browser-bound guest import is deferred to the Phase 2 admin UI); source schema validated via `SHOW TABLES`/`DESCRIBE`; guest rows require both the matching legacy cookie and current Pinnit guest token; resumable via `last_id`; source data never modified; failed rows remain retryable and status persists in `pinnit_legacy_migration`.
- Uninstall is opt-in via `pinnit_settings.delete_on_uninstall`; deactivation drops nothing.
- Tests: PHPUnit 9.6 + wp-phpunit ~6.6.0 against wp-env at both the minimum (WP 6.6.2 / PHP 8.3 / MariaDB 10.11) and current (WP 7.1.5 / PHP 8.5 / MariaDB 10.11) matrix pairs. `TestCase` removes the suite's temporary-table filters so real `dbDelta` DDL is exercised, and resets schema per test.
- Tooling: pnpm pinned via `packageManager`; `composer.lock` committed; `vendor/` gitignored. Composer scripts: `test`, `lint` (both PHPCS rulesets: strict runtime + relaxed tests), `lint:tests`, `lint:fix`. pnpm scripts: `lint:php` (syntax via wp-env fallback), `lint:php:standards` (PHPCS via the composer:2 Docker image — the host has no PHP CLI), `test:php` (PHPUnit inside the wp-env tests container).
- Composer compatibility: pin `doctrine/instantiator` to 2.0.0 in development dependencies because newer 2.x releases require PHP 8.4, while Pinnit's minimum is PHP 8.3. Verified frozen lock installation on PHP 8.3 and PHP 8.5.
- CI (`.github/workflows/ci.yml`): `checks` job runs `composer validate`, locked Composer installation, both PHPCS rulesets, `composer audit`, plus pnpm lint/audit/license steps. The `php-tests` job runs PHPUnit against the minimum pair (WordPress 6.6.2 / PHP 8.3) and current pair (WordPress 7.1.5 / PHP 8.5), using wp-env matrix environment variables.

### Commands run and results (this phase, final state)

- `docker run --rm -v "$PWD:/app" -w /app composer:2 composer lint` → both PHPCS rulesets pass (0 errors, 0 warnings after phpcbf; 14 auto-fixable violations fixed: 2 runtime alignment, 12 quote-style in `tests/php/wp-tests-config.php`).
- `pnpm test:php` on the minimum pair → `OK (38 tests, 147 assertions)`.
- `WP_ENV_CORE='WordPress/WordPress#7.1.5' WP_ENV_PHP_VERSION='8.5' WP_ENV_MARIADB_VERSION='10.11' pnpm test:php` → `OK (38 tests, 147 assertions)`.
- `pnpm lint:php` → syntax check passes for every PHP file (40 files checked in the wp-env cli container).
- `pnpm lint:js` → exit 0.
- `docker run --rm -v "$PWD:/app" -w /app composer:2 composer lint` → both PHPCS rulesets pass (0 errors, 0 warnings).
- `docker run ... composer:2 composer validate --no-check-publish && composer audit` → composer.json valid; no security advisories in the Composer lock.
- Known gaps, deliberately deferred: the browser-bound admin trigger for guest-list migration and a Composer autoload smoke test land with Phase 2/3 work. Recheck the current matrix versions before release.
