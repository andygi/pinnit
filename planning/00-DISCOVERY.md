# Phase 0 — Discovery and repository setup

## Objective

Resolve product, policy, compatibility, and migration questions; establish a clean Pinnit repository and reproducible baseline before feature implementation.

## Tasks

- [ ] Obtain the old WordPress.org closure notice/security report and identify the exact affected release. Compare that release with the source and generated `dist/` in this repository. Do not attribute closure to a specific finding without evidence.
- [ ] Ask the Plugin Team to clarify the relationship between the closed/legacy listing and a new submission, and what continuity or migration wording is permitted.
- [x] Confirm the product display name as **Pinnit** (user-confirmed).
- [x] Confirm the GitHub repository URL as `https://github.com/andygi/pinnit`; the plan-only commit is published on `main`.
- [x] Select `pinnit` as the provisional development slug and text domain. The final WordPress.org slug is a Phase 4 pre-review gate after the ZIP is ready.
- [ ] Confirm the WordPress.org owner account, license, and name/trademark checks before submission.
- [x] Inventory legacy migration/compatibility surfaces from the checked-out source and docs: schema, options, guest cookie, shortcodes, hooks, CSS/JS selectors, share URLs, stored data, and documented workflows. See [Phase 0 findings](00-DISCOVERY-RESULTS.md). Confirm against the affected release when its exact version/report is available.
- [ ] Decide product requirements: logged-in and guest behavior, share access, privacy/retention, migration UX, supported post types, multisite model, deactivation/uninstall semantics, minimum WordPress/PHP/database versions, and compatibility period for legacy aliases.
- [ ] Audit dependencies, licenses, and security advisories. Record evidence and decisions; an inventory alone is not a vulnerability finding.
- [ ] Capture functional and performance baselines for representative logged-in/guest list flows, shortcodes, admin, small/large lists, assets, requests, and query counts.
- [ ] Define acceptance criteria and supported compatibility matrix. Select the testing/build tooling only after checking it against that matrix. Use pnpm as the only JavaScript package manager; pin its version in `package.json` using `packageManager` and document the expected Corepack/setup workflow.
- [ ] After product and migration decisions are settled, scaffold the plugin in the user-created clean `https://github.com/andygi/pinnit` repository using `pinnit` as the provisional slug/text domain. Keep final WordPress.org slug confirmation as a Phase 4 pre-review gate. Do not copy `.git`, secrets, generated `dist/`, `node_modules/`, or `vendor/` from the legacy repository.

## Progress

The product display name, GitHub owner/repository URL, and repository-level static compatibility inventory are confirmed. Planning files are published on `main`; the plugin scaffold remains pending. Closure evidence, WordPress.org account/licensing, product decisions, dependency/license/advisory review, runtime baselines, and Pinnit scaffold remain open. The final WordPress.org slug is deferred to the Phase 4 pre-review gate. See [Phase 0 findings](00-DISCOVERY-RESULTS.md) for what is verified and what is pending.

## Exit criteria

- [ ] Closure findings and unknowns are documented without speculation.
- [ ] Plugin Team relationship/continuity guidance is recorded; no unapproved claims are planned.
- [ ] Pinnit display name, repository, and provisional development slug are recorded; license intent is decided.
- [ ] Migration contract, privacy/data lifecycle, multisite, and compatibility decisions are written down.
- [ ] A clean Pinnit repository exists with reproducible lint/build/CI baseline and documented setup.
- [ ] Baseline measurements and test strategy can be repeated from a clean checkout.

## Gate

Do not start implementation in the legacy repository. If external responses or repository creation are pending, record the blocker and continue only with independent local discovery tasks.
