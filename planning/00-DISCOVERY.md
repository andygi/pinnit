# Phase 0 — Discovery and repository setup

## Objective

Resolve product, policy, compatibility, and migration questions; establish a clean Pinnit repository and reproducible baseline before feature implementation.

## Tasks

- [x] Record the user-confirmed status that GD Mylist is closed. The user says no further closure details are needed; do not pursue the closure cause or make cause-specific claims.
- [x] Treat Pinnit as a new, separate product in plan and copy. Do not claim it fixes, continues, or is endorsed as the successor to GD Mylist. Revisit Plugin Team guidance only if a continuity claim or policy question arises before submission.
- [x] Confirm the product display name as **Pinnit** (user-confirmed).
- [x] Confirm the GitHub repository URL as `https://github.com/andygi/pinnit`; the plan-only commit is published on `main`.
- [x] Select `pinnit` as the provisional development slug and text domain. The final WordPress.org slug is a Phase 4 pre-review gate after the ZIP is ready.
- [ ] Confirm the WordPress.org owner account, license, and name/trademark checks before submission.
- [x] Inventory legacy migration/compatibility surfaces from the checked-out source and docs: schema, options, guest cookie, shortcodes, hooks, CSS/JS selectors, share URLs, stored data, and documented workflows. See [Phase 0 findings](00-DISCOVERY-RESULTS.md); treat the inventory as current-checkout reference, not as evidence about the closure cause.
- [x] Record accepted defaults: optional guest lists, read-only sharing, user-initiated migration, posts/pages plus WooCommerce when installed, data retained on deactivation, and permanent uninstall cleanup only by explicit choice.
- [ ] Decide remaining requirements: privacy/export/erase details, multisite model, legacy alias period, migration handling for guest records, and minimum WordPress/PHP/database versions.
- [x] Inventory legacy dependency versions and metadata/license inconsistencies in [Phase 0 findings](00-DISCOVERY-RESULTS.md); none are approved for Pinnit reuse by default.
- [ ] Before adding a Pinnit dependency or reusing a legacy asset, check current advisories, maintenance, license/provenance, and supported runtimes; add automated checks to CI.
- [ ] Capture functional and performance baselines for representative logged-in/guest list flows, shortcodes, admin, small/large lists, assets, requests, and query counts.
- [ ] Define acceptance criteria and supported compatibility matrix. Select the testing/build tooling only after checking it against that matrix. Use pnpm as the only JavaScript package manager; pin its version in `package.json` using `packageManager` and document the expected Corepack/setup workflow.
- [ ] After product and migration decisions are settled, scaffold the plugin in the user-created clean `https://github.com/andygi/pinnit` repository using `pinnit` as the provisional slug/text domain. Keep final WordPress.org slug confirmation as a Phase 4 pre-review gate. Do not copy `.git`, secrets, generated `dist/`, `node_modules/`, or `vendor/` from the legacy repository.

## Progress

The product display name, GitHub owner/repository URL, static compatibility inventory, closed-listing status, and accepted product defaults are recorded. Planning files are published on `main`; the plugin scaffold remains pending. WordPress.org account/licensing, remaining product decisions, dependency/license/advisory review, runtime baselines, and Pinnit scaffold remain open. The final WordPress.org slug is deferred to the Phase 4 pre-review gate. See [Phase 0 findings](00-DISCOVERY-RESULTS.md) for what is verified and what is pending.

## Exit criteria

- [x] GD Mylist closed status is recorded without guessing the cause; no cause-specific claims are planned.
- [x] Pinnit is treated as a separate new product; no successor/security-fix claim is planned.
- [ ] Pinnit display name, repository, and provisional development slug are recorded; license intent is decided.
- [ ] Accepted migration/data-lifecycle defaults and remaining privacy, multisite, migration, and compatibility decisions are documented.
- [ ] A clean Pinnit repository exists with reproducible lint/build/CI baseline and documented setup.
- [ ] Baseline measurements and test strategy can be repeated from a clean checkout.

## Gate

Do not start implementation in the legacy repository. If external responses or repository creation are pending, record the blocker and continue only with independent local discovery tasks.
