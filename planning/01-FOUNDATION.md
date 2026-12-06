# Phase 1 — Secure foundation and data model

## Prerequisites

Phase 0 exit criteria are met. All implementation happens in the clean Pinnit repository.

## Tasks

- [ ] Define threat model for authenticated owners, guests, shared read-only lists, administrators, and multisite if supported.
- [ ] Establish namespaced PHP structure for bootstrap, settings, identity, persistence, migrations, and shared services; guard executable PHP entry points.
- [ ] Implement versioned, repeatable schema installation/migrations with WordPress charset/collation. Decide custom table versus another model using the documented access patterns.
- [ ] Preserve data on deactivation. Put any permanent cleanup behind deliberate uninstall behavior and the documented retention choice.
- [ ] Design owner identity so mutations derive the authenticated owner server-side. Bind guest writes to an unguessable server-validated token. Shared-list access is read-only.
- [ ] Specify and implement validation, sanitization, escaping, prepared queries, capability checks, and structured errors at trust boundaries.
- [ ] Implement explicit migration from legacy table/options only after user initiation. Validate source schema; handle duplicates; make retries safe; preserve source data on failure; record completion.
- [ ] Add unit/integration coverage for fresh install, upgrade, repeat migration, malformed legacy data, duplicate records, deactivation retention, uninstall, ownership, and guest identity.
- [ ] Establish dependency/build tooling with pnpm and `pnpm-lock.yaml`. Prefer `@wordpress/scripts` if it fits Phase 0's compatibility decision; pin pnpm in `package.json`, use frozen-lockfile installs in CI, and remove unused legacy packages only after source/license review.

## Exit criteria

- [ ] Security boundaries are enforced in the data/API layer, not only UI.
- [ ] Migrations are repeatable and non-destructive on failure; deactivation retains data.
- [ ] Schema, identity, lifecycle, multisite, and migration decisions are documented and tested.
- [ ] Clean install, upgrade, migration, and rollback scenarios have automated coverage.
- [ ] CI supports the agreed minimum and current WordPress/PHP matrix; dependency and license checks run.
