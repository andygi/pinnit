# Phase 0 — Discovery and repository setup

## Objective

Resolve product, policy, compatibility, and migration questions; establish a clean Pinnit repository and reproducible baseline before feature implementation.

## Tasks

- [x] Record the user-confirmed status that GD Mylist is closed. The user says no further closure details are needed; do not pursue the closure cause or make cause-specific claims.
- [x] Treat Pinnit as a new, separate product in plan and copy. Do not claim it fixes, continues, or is endorsed as the successor to GD Mylist. Revisit Plugin Team guidance only if a continuity claim or policy question arises before submission.
- [x] Confirm the product display name as **Pinnit** (user-confirmed).
- [x] Confirm the GitHub repository URL as `https://github.com/andygi/pinnit`; the plan-only commit is published on `main`.
- [x] Select `pinnit` as the provisional development slug and text domain. The final WordPress.org slug is a Phase 4 pre-review gate after the ZIP is ready.
- [ ] Confirm the WordPress.org owner account, license/provenance of any reused code, and name/trademark checks before submission.
- [x] Inventory legacy migration/compatibility surfaces from the checked-out source and docs: schema, options, guest cookie, shortcodes, hooks, CSS/JS selectors, share URLs, stored data, and documented workflows. See [Phase 0 findings](00-DISCOVERY-RESULTS.md); treat the inventory as current-checkout reference, not as evidence about the closure cause.
- [x] Record accepted defaults: optional guest lists, read-only sharing, user-initiated migration, posts/pages plus WooCommerce when installed, data retained on deactivation, and permanent uninstall cleanup only by explicit choice.
- [x] Record v1 foundation defaults: single-site only, WordPress 6.6+, PHP 8.3+, GPL-2.0-or-later subject to rights review, and guest-list migration only from the current browser when its legacy cookie matches (no bulk guest import).
- [ ] Decide privacy/export/erase details and the legacy alias support period; confirm database compatibility and license/provenance before release.
- [x] Inventory legacy dependency versions and metadata/license inconsistencies in [Phase 0 findings](00-DISCOVERY-RESULTS.md); none are approved for Pinnit reuse by default.
- [ ] Before adding a Pinnit dependency or reusing a legacy asset, check current advisories, maintenance, license/provenance, and supported runtimes; add automated checks to CI.
- [ ] Capture functional and performance baselines for representative logged-in/guest list flows, shortcodes, admin, small/large lists, assets, requests, and query counts.
- [ ] Define acceptance criteria and supported compatibility matrix. Select the testing/build tooling only after checking it against that matrix. Use pnpm as the only JavaScript package manager; pin its version in `package.json` using `packageManager` and document the expected Corepack/setup workflow.
- [x] Add the initial guarded Pinnit bootstrap, namespaced plugin class, metadata, pnpm manifest, and project instructions in the new repository. Keep the final WordPress.org slug confirmation as a Phase 4 pre-review gate; do not copy `.git`, secrets, generated `dist/`, `node_modules/`, or `vendor/` from the legacy repository.

## Progress

The product identity, closed-listing status, accepted product defaults, and initial scaffold are recorded. Planning and scaffold are in the new repository. WordPress.org account/licensing, remaining privacy/alias decisions, dependency/license/advisory review, runtime baselines, and reproducible CI/build remain open. The final WordPress.org slug is deferred to the Phase 4 pre-review gate. See [Phase 0 findings](00-DISCOVERY-RESULTS.md) for what is verified and what is pending.

## Exit criteria

- [x] GD Mylist closed status is recorded without guessing the cause; no cause-specific claims are planned.
- [x] Pinnit is treated as a separate new product; no successor/security-fix claim is planned.
- [x] Pinnit display name, repository, provisional development slug, and license intent are recorded (license provenance review remains open).
- [x] Accepted migration/data-lifecycle and v1 foundation defaults are documented; remaining privacy and legacy alias decisions are tracked separately.
- [ ] A clean Pinnit repository exists with reproducible lint/build/CI baseline and documented setup.
- [ ] Baseline measurements and test strategy can be repeated from a clean checkout.

## Gate

Do not start implementation in the legacy repository. If external responses or repository creation are pending, record the blocker and continue only with independent local discovery tasks.
