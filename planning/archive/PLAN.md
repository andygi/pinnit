# Pinnit product plan — context and design constraints

The ordered execution sequence and phase gates live in [README.md](README.md) and `00-DISCOVERY.md` through `06-RELEASE.md`. This document retains cross-cutting design context and findings from the GD Mylist audit. Treat implementation facts below as observations to revalidate against the available legacy source; do not infer the closed release's exact contents or cause.

## Goal and boundaries

Build Pinnit as a new, maintainable WordPress wishlist plugin with interactive React-based frontend and admin interfaces. The current repository is a legacy reference and possible migration source, not the new product's release repository. New implementation work belongs in a clean repository after Phase 0. The user has expanded v1's goal to a full, safe, tested replacement for GD Mylist's audited user features and integration surfaces; Phase 4 owns the parity matrix. No new listing should be represented as an approved fix or continuation of a legacy listing unless WordPress.org guidance permits that claim.

Pinnit is the canonical product name. `pinnit` is a provisional slug until confirmed. “GD Mylist” and `gd-mylist` refer to the old plugin and its identifiers only.

## Legacy repository findings to verify

- The plugin uses PHP classes, WordPress hooks, shortcodes, custom AJAX handlers, and a custom table.
- Frontend uses jQuery, vendored Handlebars, fetched templates, and per-button global data; current JS uses `eval()` to read those variables.
- Plugin assets appear to enqueue broadly. Verify actual runtime hooks and generated distribution files.
- Admin settings use PHP and WordPress Settings API.
- Legacy SQL includes a direct/unprepared lookup; AJAX receives client-supplied user IDs. Nonces alone do not authorize ownership.
- List rendering has no pagination and performs per-item data work.
- Deactivation currently drops the plugin table. A separate uninstall file appears invalid/unwired. Recheck before any migration implementation; never use deactivation for permanent deletion.
- Legacy CI, dependency pins, metadata, and license declarations are old/inconsistent. Audit actual shipped artifacts and licenses; do not equate age with a confirmed vulnerability.
- Legacy global PHP names and unguarded entry points should not be copied into Pinnit's implementation.

The relevant legacy migration surfaces are summarized in [the Phase 0 findings](00-DISCOVERY-RESULTS.md); revalidate them against the exact affected release before migration. The legacy source remains in the separate [GD Mylist repository](https://github.com/andygi/gd-mylist).

## Architecture direction

```text
pinnit/
├── pinnit.php                 # guarded bootstrap and lifecycle
├── includes/                  # PHP services, settings, API, migrations
├── src/admin/                 # React admin source
├── src/frontend/              # React frontend source
├── build/                     # production bundles and asset metadata
├── tests/php/                 # unit and WordPress integration tests
├── tests/js/                  # component/unit tests
├── tests/e2e/                 # browser workflows
├── languages/                 # translation catalogs
├── assets/                    # local plugin assets
├── uninstall.php              # deliberate permanent cleanup, if opted in
├── package.json
├── composer.json
└── readme.txt
```

PHP owns WordPress integration, authorization, data access, migrations, REST endpoints, and rendering mount points. React handles interactive UI. Use `@wordpress/element` and `@wordpress/scripts` if compatible with the minimum WordPress version selected in Phase 0. Keep admin/frontend bundles separate and enqueue conditionally. Include only local runtime dependencies in the distributed package.

A candidate API namespace is `pinnit/v1`. Its list/add/remove operations require schema validation, explicit permissions, safe bounded responses, and structured errors. Shortcodes remain a compatibility layer; a block is the new editor integration. Preserve or safely adapt legacy hooks, AJAX consumers, markup/data contracts, and share URLs as required by the Phase 4 parity matrix.

## Cross-cutting requirements

- **Security:** derive logged-in identity server-side; bind guest writes to an unguessable validated token; keep shared views read-only; validate post eligibility; use prepared queries, output escaping, capability checks, and remove unsafe inline JS/eval patterns. A nonce is CSRF protection, not authorization.
- **Data lifecycle:** use versioned, repeatable, prefix-aware schema migrations. Deactivation retains user data. Define and test explicit uninstall/retention behavior. Migration from GD Mylist is opt-in, validated, retry-safe, and preserves source data on failure.
- **Privacy:** document stored identifiers, sharing behavior, retention, and personal-data exporter/eraser requirements. Avoid telemetry, remote assets, and external requests without a clear, authorized product decision.
- **Performance:** measure first; conditionally enqueue assets; paginate lists; avoid repeated per-row queries; index common owner/item lookup patterns after validating duplicates; use small local icons and cache/version build assets.
- **Quality:** unique namespace/prefix, direct-access guards, WordPress APIs, testable services, structured errors, accessible controls, translation-ready PHP/JS, dependency/license checks, and source-readable release assets.
- **Testing:** fast lint/build/JS checks; PHP WordPress integration tests; focused browser workflows; deterministic disposable Docker-backed WordPress environment where useful. Do not make Docker a prerequisite for container-free lint/build/unit checks.
- **Release:** metadata follows actual CI; inspect the exact zip; verify compatibility, source, licenses, security, privacy, accessibility, performance, migration, uninstall, and rollback before submission.

## Candidate verification matrix

Agree exact supported values in Phase 0, then test both the published minimum and a current WordPress/PHP combination. The old PHPUnit 7/Travis setup is not a suitable default for a new project. Use pnpm exclusively for JavaScript dependencies, scripts, and CI installs; do not use npm or Yarn for Pinnit. Pin the pnpm release in `package.json` with `packageManager`, commit `pnpm-lock.yaml`, and use frozen-lockfile installs in CI. Candidate tooling includes `wp-env`, PHPUnit compatible with the matrix, Vitest, Playwright, PHPCS, and dependency/license scanning. Confirm current package behavior and requirements during implementation; do not treat these candidates as pinned decisions.
