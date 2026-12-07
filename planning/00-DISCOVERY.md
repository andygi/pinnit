# Phase 0 — Discovery and repository setup

## Objective

Resolve product, policy, compatibility, and migration questions; establish a clean Pinnit repository and reproducible baseline before feature implementation.

## Tasks

- [x] Record the user-confirmed status that GD Mylist is closed. The user says no further closure details are needed; do not pursue the closure cause or make cause-specific claims.
- [x] Treat Pinnit as a new, separate product in plan and copy. Do not claim it fixes, continues, or is endorsed as the successor to GD Mylist. Revisit Plugin Team guidance only if a continuity claim or policy question arises before submission.
- [x] Confirm the product display name as **Pinnit** (user-confirmed).
- [x] Confirm the GitHub repository URL as `https://github.com/andygi/pinnit`; the plan-only commit is published on `main`.
- [x] Select `pinnit` as the provisional development slug and text domain. The final WordPress.org slug is a Phase 6 pre-review gate after the ZIP is ready.
- [ ] Confirm the WordPress.org owner account and complete name/trademark checks before submission; confirm license/provenance for any reused code/assets before reuse.
- [x] Inventory legacy migration/compatibility surfaces from the checked-out source and docs: schema, options, guest cookie, shortcodes, hooks, CSS/JS selectors, share URLs, stored data, and documented workflows. See [Phase 0 findings](00-DISCOVERY-RESULTS.md); treat the inventory as current-checkout reference, not as evidence about the closure cause.
- [x] Record accepted defaults: optional guest lists, read-only sharing, user-initiated migration, posts/pages plus WooCommerce when installed, data retained on deactivation, and permanent uninstall cleanup only by explicit choice.
- [x] Record v1 foundation defaults: single-site only, WordPress 6.6+, PHP 8.3+, GPL-2.0-or-later subject to rights review, and guest-list migration only from the current browser when its legacy cookie matches (no bulk guest import).
- [x] Record privacy defaults: implement WordPress personal-data export/erase hooks for authenticated list records; do not collect analytics or remote assets; provide guest users a way to clear their browser-bound list; document any list sharing and retention before release.
- [x] Record the initial compatibility direction (the two documented shortcode aliases) and its later superseding decision: on 2026-12-07 the user expanded the requirement to a full, safe, tested replacement for all audited GD Mylist user features and integrations. Phase 4 owns the parity matrix; do not copy unsafe implementation details.
- [x] Select a conservative database test baseline: MySQL 8.4 and MariaDB 10.11, matching current WordPress.org recommendations. Recheck before release; do not claim older database support without CI coverage.
- [x] Inventory legacy dependency versions and metadata/license inconsistencies in [Phase 0 findings](00-DISCOVERY-RESULTS.md); none are approved for Pinnit reuse by default.
- [x] Define the dependency review gate: check active maintenance, advisories, supported runtimes, and license/provenance before adding packages or reusing legacy code/assets; run pnpm and Composer security audits plus license inventory in CI once dependencies exist.
- [x] Start the disposable WordPress 6.6.2 / PHP 8.3 / MariaDB 10.11 environment and capture an initial synthetic guest shortcode/list response baseline for one-item and 100-item lists (see [Phase 0 findings](00-DISCOVERY-RESULTS.md)).
- [x] Capture synthetic baseline responses and query counts for small/large guest lists, guest add/remove AJAX, authenticated list/button pages, and the legacy settings screen (see [Phase 0 findings](00-DISCOVERY-RESULTS.md)).
- [x] Run the repeatable Playwright baseline command and record browser asset-transfer measurements and timings before feature work (see [Phase 0 findings](00-DISCOVERY-RESULTS.md)).
- [x] Define the initial verification strategy and compatibility matrix below. Use pnpm as the only JavaScript package manager, pinned through `packageManager`; use Corepack to activate that version. CI will use frozen-lockfile installs.
- [x] Add the initial guarded Pinnit bootstrap, namespaced plugin class, metadata, pnpm manifest, and project instructions in the new repository. Keep the final WordPress.org slug confirmation as a Phase 6 pre-review gate; do not copy `.git`, secrets, generated `dist/`, `node_modules/`, or `vendor/` from the legacy repository.

## Progress

The product identity, accepted defaults, initial scaffold, privacy direction, initial shortcode alias decision, database test baseline, and verification stack are recorded. The user later expanded compatibility to full audited feature/integration parity; see Phase 4. The pinned wp-env environment is running; synthetic guest, authenticated, admin, and AJAX browser baselines with SQL counts are captured and repeatable through `pnpm baseline`. Local CI-equivalent checks pass, and the GitHub Actions workflow passed on commit `89f8388`, including a clean frozen-lockfile install. Phase 0 discovery is complete. WordPress.org owner/name checks and rights provenance remain gates before submission or reuse, as documented above. The final WordPress.org slug is deferred to the Phase 6 pre-review gate. See [Phase 0 findings](00-DISCOVERY-RESULTS.md) for evidence and limitations.

## Exit criteria

- [x] GD Mylist closed status is recorded without guessing the cause; no cause-specific claims are planned.
- [x] Pinnit is treated as a separate new product; no successor/security-fix claim is planned.
- [x] Pinnit display name, repository, provisional development slug, and license intent are recorded (license provenance review remains open).
- [x] Accepted migration/data-lifecycle and v1 foundation defaults are documented; remaining privacy and legacy alias decisions are tracked separately.
- [x] A clean Pinnit repository exists with reproducible lint/CI baseline and documented setup; production build configuration is deferred until frontend sources exist.
- [x] Browser baseline measurements and the test strategy can be repeated from a clean checkout with the documented local GD Mylist override.

## Proposed verification matrix and tooling

- **Support target:** single-site; WordPress 6.6+; PHP 8.3+; database baseline MySQL 8.4 or MariaDB 10.11. Verify the minimum and current WordPress/PHP/database combinations before release.
- **JavaScript:** Node.js LTS, pnpm pinned by `packageManager`, `@wordpress/scripts` for build/lint/test scripts where compatible with the support target. Commit `pnpm-lock.yaml`; CI uses `pnpm install --frozen-lockfile`.
- **PHP:** PHP syntax lint runs on PHP 8.3. Add Composer-managed PHPUnit and PHP_CodeSniffer with WordPress Coding Standards when Phase 1 implementation begins; test PHP 8.3 and a current supported PHP release.
- **WordPress integration:** `@wordpress/env` (`wp-env`) with Docker for disposable WordPress integration tests. Keep lint/build/unit checks runnable without Docker.
- **Browser acceptance:** Playwright for high-value user journeys after the frontend exists.
- **CI and supply chain:** GitHub Actions runs frozen pnpm installation, JavaScript/PHP syntax checks, Composer metadata validation, and pnpm advisory audit. Dependabot monitors pnpm through GitHub's `npm` ecosystem label, Composer, and GitHub Actions. Direct dependency license/provenance checks remain release gates; no legacy runtime dependency is reused.
- **Setup prerequisite:** Docker Desktop and the pnpm-pinned wp-env environment are working. PHP 8.3 runs inside wp-env; the local host does not need PHP. Playwright baseline and local CI-equivalent checks pass. Production build configuration will be selected when buildable frontend sources exist; the GitHub-hosted workflow still needs its first run.

## Gate

Do not start implementation in the legacy repository. If external responses or repository creation are pending, record the blocker and continue only with independent local discovery tasks.
