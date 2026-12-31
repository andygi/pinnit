# Pinnit delivery plan

This folder contains the ordered plan for building Pinnit as a new WordPress plugin. Work in a new, clean Pinnit repository after the discovery gate; this GD Mylist repository is a read-only reference and migration source.

## Local checkout on this Mac

The requested working copy is `/Users/test/lavori/github/pinnit/pinnit-repo/`. This is a workstation-specific path; the GitHub remote remains `https://github.com/andygi/pinnit.git`.

## Execution order

1. [00 — Discovery and repository setup](00-DISCOVERY.md)
2. [01 — Secure foundation and data model](01-FOUNDATION.md)
3. [02 — REST API and admin](02-API-ADMIN.md)
4. [03 — Frontend, block, and shortcode](03-FRONTEND.md)
5. [04 — GD Mylist feature parity](04-LEGACY-PARITY.md), executed in ordered parts:
   - [04a — Core parity](04a-LEGACY-PARITY-CORE.md) (complete; see its closure matrix)
   - [04b — Pinnit feature completion](04b-FEATURE-COMPLETION.md) (revised scope: automatic insertion, Pinnit-native theme hooks, browser coverage, performance recheck)
   - [04c — Button styling conventions](04c-BUTTON-STYLE-CONVENTIONS.md) (research + adopt a common WordPress button CSS class if one is reliable)
6. [05 — Admin usability and basic-user documentation](05-ADMIN-AND-GUIDES.md) (complete; see its phase document)
7. [05B — Button customization: pin icon, editable labels, and shared button classes](05b-BUTTON-CUSTOMIZATION.md)
8. [06 — WordPress.org release](06-RELEASE.md), executed in ordered parts:
   - [06a — Release preparation](06a-RELEASE-PREPARATION.md) (user review gate: metadata, readme page copy, listing assets, tested ZIP — especially how the plugin page becomes visible on wordpress.org) — **complete; gate passed 2026-12-13.**
   - [06b — Release execution](06b-RELEASE-EXECUTION.md) (runbook: submission, slug confirmation, SVN staging/tagging, publication verification; includes the accounts/credentials/URLs checklist). **Complete 2026-12-30:** approved after review round 1 (AUTOPREREVIEW); 1.0.0 published via SVN r3903869 and verified end to end (plugin page, download, support forum); maintenance cadence recorded in 06b. Phase 6 complete — all planned phases 0–6 are done.

The ordered path is: implement the new frontend, close the functionality parity matrix and complete Pinnit's feature set, improve admin usability and basic-user guidance, finish button customization (icon choice, editable labels, shared button classes), then prepare and publish the WordPress.org release. The SVN workflow is in [Phase 6B](06b-RELEASE-EXECUTION.md#release-steps). Do not skip a phase gate. Record decisions and test evidence in this repository. The name **Pinnit** and candidate slug `pinnit` may be used during development; confirm/change WordPress.org's generated slug after preparing the complete submission ZIP and before review begins. Any Plugin Team guidance about continuity is needed only if a continuity claim or policy question is introduced; do not make cause-specific claims.

## Scope and decisions

- Product name: **Pinnit**. Candidate GitHub and WordPress.org slug/text domain: `pinnit`. Use it for development; WordPress.org shows the proposed slug at ZIP submission. Confirm/change it before review starts. Do not assume it is available or final beforehand.
- Build a new plugin and repository; do not continue modernization in this legacy checkout or carry its Git history forward.
- Use **pnpm** for all Pinnit JavaScript/package management and scripts. Do not use npm or Yarn for Pinnit. Commit `pnpm-lock.yaml`, pin the pnpm version through `packageManager`, and use frozen-lockfile installs in CI.
- **GD Mylist compatibility is descoped (user decision).** The legacy plugin is deprecated and unused since 2020; there is no existing audience to stay compatible with. Pinnit reproduces the legacy plugin's user-visible functionality as Pinnit-native features and provides its own extension points (`pinnit_*` hooks). No `gd_*` shortcode aliases, theme hooks, AJAX adapters, markup/JS bridges, legacy share entry points, or migration tooling are shipped. The legacy source is a behavioral reference only (see [04a-legacy-audit.md](04a-legacy-audit.md)).
- Target React through WordPress `@wordpress/element`; keep PHP responsible for WordPress integration and data access. Confirm the WordPress/PHP minimums against the chosen APIs before implementation.
- Phase 3 provides the new frontend, block, and shortcodes. Phase 4 closed functionality parity for the legacy plugin's user-visible features and then removed the legacy compatibility shims (shortcode aliases, migration importer) when the user descoped GD Mylist compatibility; [Phase 4B](04b-FEATURE-COMPLETION.md) adds automatic insertion and Pinnit-native theme hooks. Do not copy unsafe implementation details.
- Phase 5 improves the admin experience and provides task-oriented instructions for basic WordPress users before release work begins.
- v1 defaults to single-site WordPress 6.6+ / PHP 8.3+ and GPL-2.0-or-later pending rights review.
- Phase 0 records the database baseline (MySQL 8.4 or MariaDB 10.11), personal-data handling direction, initial shortcode scope, and verification stack. See [00-DISCOVERY-RESULTS.md](00-DISCOVERY-RESULTS.md) for measurements and Phase 0 evidence.
- Keep security, privacy, accessibility, localization, performance, license, and WordPress.org review requirements as release criteria, not post-release cleanup.

## Reference material

The [Phase 0 findings](00-DISCOVERY-RESULTS.md) record the legacy behavior relevant to migration and parity. They are not Pinnit's architecture specification. The [design context](PLAN.md) provides additional background; phase documents control execution order and gates.
