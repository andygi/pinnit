# Contributing to Pinnit

Thanks for contributing! Pinnit is a WordPress wishlist plugin. This guide covers the development workflow.

## Setup

- Install a current Node.js LTS and **pnpm** (the version is pinned in `package.json` under `packageManager`; enable it with Corepack or your Node version manager).
- Install dependencies: `pnpm install`
- PHP tests run inside [wp-env](https://github.com/WordPress/wp-env) Docker containers: `pnpm env:start` first. PHP dev dependencies must be installed into `vendor/` (see CI for the exact Composer step).

## Commands

| Task | Command |
|------|---------|
| Build production assets | `pnpm build` |
| JS tests (Vitest, no containers) | `pnpm test:js` |
| PHP tests (needs `pnpm env:start`) | `pnpm test:php` |
| Browser e2e (needs `pnpm env:start`) | `pnpm test:e2e` |
| JS lint (syntax) | `pnpm lint:js` |
| JS lint (WordPress rules) | `pnpm lint:js:wp` |
| PHP lint (needs `pnpm env:start`) | `pnpm lint:php` |
| PHP coding standards (Docker) | `pnpm lint:php:standards` |

CI (`.github/workflows/ci.yml`) runs the same commands — keep them green locally before opening a PR.

## Ground rules

- Use **pnpm only** for JavaScript dependencies; commit `pnpm-lock.yaml` with dependency changes.
- PHP follows WordPress coding standards (PHPCS); JavaScript follows the WordPress ESLint rules.
- Keep plugin integration and persistence in `includes/`, React sources in `src/`, and generated assets in `build/` (never commit `build/` changes by hand — run `pnpm build`).
- Deactivation preserves data; permanent deletion is an explicit uninstall choice.

## Pull requests

This repository requires pull requests to `main` — direct pushes are blocked. Fork or branch, make your change, run the checks above, and open a PR describing what and why.

## Documentation

Project documentation lives in [`docs/`](docs/):

- `user-guide.md` — plain-language guide for site administrators
- `api.md` — REST API reference (`pinnit/v1`)
- `data-model.md` — database schema and data model
- `frontend.md` — frontend architecture notes
- `threat-model.md` — security and threat model
- `screenshots/` — screenshots used in the documentation

## Planning

Improvements and fixes for the next release are collected in the [improvement backlog](planning/07-NEXT-RELEASE.md). You can also open a GitHub issue using the issue template.
