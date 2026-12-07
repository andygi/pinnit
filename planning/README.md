# Pinnit delivery plan

This folder contains the ordered plan for building Pinnit as a new WordPress plugin. Work in a new, clean Pinnit repository after the discovery gate; this GD Mylist repository is a read-only reference and migration source.

## Local checkout on this Mac

The requested working copy is `/Users/test/lavori/github/pinnit/pinnit-repo/`. This is a workstation-specific path; the GitHub remote remains `https://github.com/andygi/pinnit.git`.

## Execution order

1. [00 — Discovery and repository setup](00-DISCOVERY.md)
2. [01 — Secure foundation and data model](01-FOUNDATION.md)
3. [02 — REST API and admin](02-API-ADMIN.md)
4. [03 — Frontend, block, and shortcode](03-FRONTEND.md)
5. [04 — GD Mylist feature parity](04-LEGACY-PARITY.md), executed in two ordered parts:
   - [04a — Core parity](04a-LEGACY-PARITY-CORE.md)
   - [04b — Legacy integration surfaces](04b-LEGACY-PARITY-INTEGRATIONS.md)
6. [05 — Admin usability and basic-user documentation](05-ADMIN-AND-GUIDES.md)
7. [06 — WordPress.org release and maintenance](06-RELEASE.md)

The ordered path is: implement the new frontend, close the full legacy behavior/integration parity matrix, improve admin usability and basic-user guidance, then prepare and publish the WordPress.org release. The SVN workflow is in [Phase 6](06-RELEASE.md#wordpressorg-publishing-path). Do not skip a phase gate. Record decisions and test evidence in this repository. The name **Pinnit** and candidate slug `pinnit` may be used during development; confirm/change WordPress.org's generated slug after preparing the complete submission ZIP and before review begins. Any Plugin Team guidance about continuity is needed only if a continuity claim or policy question is introduced; do not make cause-specific claims.

## Scope and decisions

- Product name: **Pinnit**. Candidate GitHub and WordPress.org slug/text domain: `pinnit`. Use it for development; WordPress.org shows the proposed slug at ZIP submission. Confirm/change it before review starts. Do not assume it is available or final beforehand.
- Build a new plugin and repository; do not continue modernization in this legacy checkout or carry its Git history forward.
- Use **pnpm** for all Pinnit JavaScript/package management and scripts. Do not use npm or Yarn for Pinnit. Commit `pnpm-lock.yaml`, pin the pnpm version through `packageManager`, and use frozen-lockfile installs in CI.
- Treat GD Mylist behavior and identifiers as compatibility inputs. Import data only through an explicit, user-initiated, tested migration.
- Target React through WordPress `@wordpress/element`; keep PHP responsible for WordPress integration and data access. Confirm the WordPress/PHP minimums against the chosen APIs before implementation.
- Phase 3 provides the new frontend, block, and the two documented shortcode aliases. Phase 4 expands the requirement to a safe, tested equivalent for every audited GD Mylist user feature and supported integration, including the legacy hooks and extension surfaces. Do not copy unsafe implementation details; record and obtain approval for any behavior that cannot be matched safely.
- Phase 5 improves the admin experience and provides task-oriented instructions for basic WordPress users before release work begins.
- v1 defaults to single-site WordPress 6.6+ / PHP 8.3+ and GPL-2.0-or-later pending rights review. Guest-list migration requires the matching legacy cookie in the current browser; no bulk guest import.
- Phase 0 records the database baseline (MySQL 8.4 or MariaDB 10.11), personal-data handling direction, initial shortcode scope, and verification stack. See [00-DISCOVERY-RESULTS.md](00-DISCOVERY-RESULTS.md) for measurements and Phase 0 evidence.
- Keep security, privacy, accessibility, localization, performance, license, and WordPress.org review requirements as release criteria, not post-release cleanup.

## Reference material

The [Phase 0 findings](00-DISCOVERY-RESULTS.md) record the legacy behavior relevant to migration and parity. They are not Pinnit's architecture specification. The [design context](PLAN.md) provides additional background; phase documents control execution order and gates.
