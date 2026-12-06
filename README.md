# Pinnit

Pinnit is a new WordPress wishlist plugin. This repository contains the initial development scaffold; the plugin features and release package are not ready yet.

## Plan

The ordered build and release plan is in [planning/README.md](planning/README.md). Phase 0 records the selected defaults and remaining decisions.

## Development tools

- Node.js with pnpm `12.21.0` for JavaScript tooling.
- PHP 8.3+ for plugin code and Composer tooling.
- Docker for the planned disposable WordPress environment.

Use pnpm exclusively. The WordPress.org slug is provisional; confirm it after preparing the complete submission ZIP and before review begins.

## Local WordPress environment

The project pins `@wordpress/env` and configures a disposable WordPress 6.6.2 / PHP 8.3 / MariaDB 10.11 site. The local environment enables `SAVEQUERIES` and adds an `X-Pinnit-Query-Count` response header through a test fixture. With Docker Desktop running, install the pinned JavaScript tooling and start it with:

```sh
pnpm install --frozen-lockfile
pnpm env:start
pnpm env:status
```

Use `pnpm env:stop` to stop the containers. To compare legacy GD Mylist behavior, create the ignored `.wp-env.override.json` with both plugins in its `plugins` array, for example:

```json
{
  "plugins": [
    ".",
    "/path/to/gd-mylist"
  ]
}
```

Use the local GD Mylist checkout path in place of `/path/to/gd-mylist`. The override is machine-specific and must not be committed. Never use real customer data in this disposable environment.

With that local override in place, run `pnpm baseline` to seed repeatable synthetic records and capture browser responses, asset transfers, SQL counts, and timings for the legacy plugin. The command modifies only the disposable wp-env database.

Run `pnpm lint:js` for JavaScript syntax checks, `pnpm lint:php` for PHP syntax checks, `pnpm audit --audit-level=high` for dependency advisories, and `pnpm license:inventory` for installed-package license metadata. PHP lint uses the running wp-env container when host PHP 8.3+ is unavailable. GitHub Actions runs these checks and validates the Composer manifest; the production asset build will be selected once frontend source files exist.
