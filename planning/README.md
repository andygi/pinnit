# Pinnit delivery plan

This folder contains the ordered plan for building Pinnit as a new WordPress plugin. Work in a new, clean Pinnit repository after the discovery gate; this GD Mylist repository is a read-only reference and migration source.

## Local checkout on this Mac

The requested working copy is `/Users/test/lavori/github/pinnit/pinnit-repo/`. This is a workstation-specific path; the GitHub remote remains `https://github.com/andygi/pinnit.git`.

## Execution order

1. [00 — Discovery and repository setup](00-DISCOVERY.md)
2. [01 — Secure foundation and data model](01-FOUNDATION.md)
3. [02 — REST API and admin](02-API-ADMIN.md)
4. [03 — Frontend, block, and shortcode](03-FRONTEND.md)
5. [04 — Release and maintenance](04-RELEASE.md)

The WordPress.org submission and SVN publishing workflow is defined in [Phase 4](04-RELEASE.md#wordpressorg-publishing-path). Do not start a later phase until its predecessor's exit criteria are met. Record decisions and evidence in the Pinnit repository. The name **Pinnit** and candidate slug `pinnit` may be used during development; confirm/change WordPress.org's generated slug after preparing the complete submission ZIP and before review begins. Any Plugin Team guidance about continuity is needed only if a continuity claim or policy question is introduced; do not make cause-specific claims. Account/licensing checks remain open.

## Scope and decisions

- Product name: **Pinnit**. Candidate GitHub and WordPress.org slug/text domain: `pinnit`. Use it for development; WordPress.org shows the proposed slug at ZIP submission. Confirm/change it before review starts. Do not assume it is available or final beforehand.
- Build a new plugin and repository; do not continue modernization in this legacy checkout or carry its Git history forward.
- Use **pnpm** for all Pinnit JavaScript/package management and scripts. Do not use npm or Yarn for Pinnit. Commit `pnpm-lock.yaml`, pin the pnpm version through `packageManager`, and use frozen-lockfile installs in CI.
- Treat GD Mylist behavior and identifiers as compatibility inputs. Import data only through an explicit, user-initiated, tested migration.
- Target React through WordPress `@wordpress/element`; keep PHP responsible for WordPress integration and data access. Confirm the WordPress/PHP minimums against the chosen APIs before implementation.
- Preserve the documented legacy shortcodes as v1 aliases and add a block. Guest lists, sharing, privacy, multisite, and uninstall retention require explicit decisions in Phase 0.
- v1 defaults to single-site WordPress 6.6+ / PHP 8.3+ and GPL-2.0-or-later pending rights review. Guest-list migration requires the matching legacy cookie in the current browser; no bulk guest import.
- Phase 0 records the initial database test baseline (MySQL 8.4 or MariaDB 10.11), personal-data handling direction, v1 shortcode aliases, and verification stack. See [00-DISCOVERY.md](00-DISCOVERY.md); no performance baseline or CI run is claimed yet.
- Keep security, privacy, accessibility, localization, performance, license, and WordPress.org review requirements as release criteria, not post-release cleanup.

## Reference material

The [Phase 0 findings](00-DISCOVERY-RESULTS.md) record the legacy behavior relevant to migration. They are not Pinnit's architecture specification. The [design context](PLAN.md) provides additional background; phase documents control execution order and gates.
