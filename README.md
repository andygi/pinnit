# Pinnit

Pinnit is a WordPress wishlist plugin: logged-in users and (optionally) guests keep a personal list of posts, pages, and other public content. It ships a `[pinnit_button]` and a `[pinnit_list]` shortcode, a `pinnit/list` block, an optional automatic button on single posts, read-only share links, `pinnit_button` / `pinnit_list` theme action hooks, and a `wp-element-button`-compatible, configurable pin button.

## For site owners

The task-oriented guide — installing, adding buttons and lists, guests, sharing, styling, privacy, and troubleshooting — lives in [docs/user-guide.md](docs/user-guide.md).

## For developers

Reference documentation:

- [docs/api.md](docs/api.md) — the `pinnit/v1` REST API and its authorization contract.
- [docs/frontend.md](docs/frontend.md) — shortcode/block/hook reference, frontend markup, styling, and accessibility.
- [docs/data-model.md](docs/data-model.md) — storage schema, ownership, and data lifecycle.
- [docs/threat-model.md](docs/threat-model.md) — security boundaries and decisions.

## Plan

The ordered build and release plan is in [planning/README.md](planning/README.md).

## Development tools

- Node.js with pnpm `12.21.0` for JavaScript tooling.
- PHP 8.3+ for plugin code and Composer tooling.
- Docker for the disposable WordPress environment.

Use pnpm exclusively. The WordPress.org slug is provisional; confirm it after preparing the complete submission ZIP and before review begins.

## Local WordPress environment

The project pins `@wordpress/env` and configures a disposable WordPress 6.6.2 / PHP 8.3 / MariaDB 10.11 site. The local environment enables `SAVEQUERIES` and adds an `X-Pinnit-Query-Count` response header through a test fixture. With Docker Desktop running, install the pinned JavaScript tooling and start it with:

```sh
pnpm install --frozen-lockfile
pnpm dev
```

`pnpm dev` builds the production assets and starts (or reuses) the wp-env containers in one step, printing the site URLs (dev site at `http://localhost:8888`, test site at `http://localhost:8889`). The equivalent step-by-step commands are:

```sh
pnpm env:start
pnpm env:status
```

Use `pnpm env:stop` to stop the containers.

## Verification commands

- `pnpm build` — production asset build (required before the dev site serves the bundles).
- `pnpm lint:js` and `pnpm lint:js:wp` — JavaScript syntax and WordPress coding standards.
- `pnpm lint:php` — PHP syntax checks through the wp-env containers (no host PHP needed).
- `pnpm lint:php:standards` — PHP coding standards via the `composer:2` image.
- `pnpm test:php` — PHPUnit suite (WP 6.6.2 / PHP 8.3 / MariaDB 10.11 inside wp-env; `vendor/` must be installed first).
- `pnpm test:js` — Vitest unit tests.
- `pnpm test:e2e` — Playwright browser suite against the local environment.
- `pnpm audit --audit-level=high` — dependency advisories; `pnpm license:inventory` — license metadata.

GitHub Actions runs the same checks; see `.github/workflows/ci.yml`.
