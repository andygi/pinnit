# Phase 4A — GD Mylist feature parity: core parity

Part A of the split [Phase 4](04-LEGACY-PARITY.md). It re-audits the legacy source and closes the core user-facing matrix rows: list lifecycle, content types, shortcodes, settings, migration, personal-data handling, and deactivation. The legacy integration surfaces (automatic insertion, theme hooks, AJAX adapters, markup/script bridge, legacy share entry points) follow in [Part B](04b-LEGACY-PARITY-INTEGRATIONS.md), which depends on this audit and these core flows.

## Prerequisites

Phases 0–3 are complete. Treat the GD Mylist checkout and its Phase 0 findings as behavioral evidence. Revalidate each behavior against the available legacy source and record the source version used; the exact WordPress.org-closed release has not been verified.

## Objective (Part A scope)

Make Pinnit a safe, supported replacement for the user-visible GD Mylist core features. Build a traceable parity matrix. For every legacy feature, record its old behavior, Pinnit behavior, implementation or replacement, and an automated acceptance test. Do not mark an item complete because a similarly named Pinnit feature exists.

## Matrix rows owned by this part

List lifecycle, content types, shortcodes, settings, migration, deactivation, and the personal-data export/erase behavior accepted in Phase 0. See the shared matrix in [Phase 4](04-LEGACY-PARITY.md).

## Parity work

- [x] Re-audit the legacy source and list every user-visible flow, setting, shortcode attribute, theme hook, content filter, AJAX action/response, URL format, CSS/DOM selector, JavaScript data contract, and supported content type. Record uncertain or undocumented behavior separately and verify it against the code before promising it. Publish the inventory so Part B can close its rows against it. — Published as [04a-legacy-audit.md](04a-legacy-audit.md) (source 1.1.1, commit `5d83c4d`).
- [x] Match the core list lifecycle for logged-in users and guests: add, remove, existing/empty list, item count, guest enable/disable, and persistence across visits. Keep Pinnit's server-derived ownership and secure guest identity.
- [x] Match content coverage for posts, pages, and WooCommerce products when WooCommerce is active. Test unsupported or unavailable post types and deleted/private content explicitly.
- [x] Complete shortcode parity for `[show_gd_mylist_btn]` and `[show_gd_mylist_list]`, including `item_id`, `styletarget`, `echo`, `share_list`, `show_count`, defaults, loop behavior, and output/return semantics. Keep Pinnit shortcodes and the `pinnit/list` block working alongside aliases.
- [x] Map legacy settings and list behavior: guest access, automatic button, add/remove/loading icons, Font Awesome option, share controls, and visible item count. Replace remote/broad icon loading with local assets while preserving an equivalent customization path. Settings that only matter to Part B surfaces (automatic insertion) may be recorded here and implemented in Part B. — Icon-class customization has no like-for-like equivalent; see the closure matrix (user decision requested).
- [x] Verify explicit migration parity for authenticated lists and the matching browser-bound guest list, including settings that have a safe Pinnit equivalent. Preserve the legacy source on success and failure; never invoke the legacy deactivation callback as a migration step.
- [x] Complete the accepted Phase 0 privacy behavior: implement and test WordPress personal-data export/erase callbacks for authenticated list records; give guests a clear way to erase their browser-bound list; document the guest retention/expiry rule.
- [x] Preserve improvements in Pinnit's data lifecycle: deactivation retains data; permanent deletion remains an explicit uninstall choice. Treat this as a deliberate safety improvement over GD Mylist and document it in the compatibility notes.
- [x] Add PHP, JavaScript, and browser acceptance coverage for each matrix row closed in this part, including legacy integrations exercised by a fixture theme/plugin. Add regressions for authorization, XSS-safe output, share privacy, and migration retries. Duplicate-rendering regressions belong to Part B with automatic insertion. — PHP and JavaScript coverage complete; browser (Playwright) coverage for the new count/clear/login controls is deferred to Part B, where the fixture theme/plugin lands (user-approved deviation 3).

## Exit criteria (Part A)

- [x] The legacy audit inventory is complete and published; every behavior promised in this part is verified against the source, with the source version recorded.
- [x] Every core matrix row (lifecycle, content types, shortcodes, settings, migration, deactivation, personal-data export/erase) has an implemented equivalent and a passing acceptance test, or a user-approved replacement is recorded.
- [x] Logged-in and matching-browser guest migrations are tested on representative real-shaped legacy data and are repeatable without changing the source.
- [x] Personal-data export/erase and guest-list clearing requirements accepted in Phase 0 are implemented and tested.
- [x] Security and privacy behavior stays enforced at Pinnit's server/API boundaries; no vulnerable legacy mechanism is reproduced.

## Closure matrix (Part A)

Evidence per row at Part A close. Test counts: `pnpm test:php` 98 tests / 419 assertions OK; `pnpm test:js` 25 tests OK; `pnpm lint:js`, `pnpm lint:js:wp`, `pnpm lint:php`, and PHPCS clean. Audit references point to [04a-legacy-audit.md](04a-legacy-audit.md).

| Row | Legacy behavior (audit ref) | Pinnit behavior | Evidence |
| --- | --- | --- | --- |
| List lifecycle | Add/remove/list/count for logged-in and guests; guest toggle (§Storage & identity, §AJAX endpoints) | Same outcomes via REST with server-derived owner; guest token with 30-day expiry; login-required button state added for anonymous users when guest lists are off | REST + repository suites; FrontendTest login-required button; button.test.jsx loginRequired |
| Content types | Posts, pages, products (§Content types) | Public post types configurable; CPTs pinnable; private content hidden but counted for the owner | FrontendTest (custom CPT pinnable, private content hidden) |
| Shortcodes | `[show_gd_mylist_btn]` (`item_id`, `styletarget`, `echo`), `[show_gd_mylist_list]` (`share_list`, `show_count`) (§Shortcodes) | Aliases complete: `styletarget`/`echo` accepted and tolerated (documented no-op), `share_list` defaults to legacy `yes`, `show_count` honored both server- and client-side | ShortcodeTest; FrontendTest show_count; list.test.jsx count line |
| Settings | Guest lists, auto button, icon classes, Font Awesome, share controls (§Settings) | Guest/sharing/content-type controls exist; migration maps `is_anonymous_allowed`; icon customization replaced by CSS class hooks + local SVG (deviation, below); auto-button setting recorded, lands in Part B | MigrationTest settings mapping; data-model.md |
| Migration | Import user rows and matching guest cookie (§Migration) | Fresh runs map safe settings; retries preserve the legacy table; authenticated and matching-browser guest import tested | MigrationTest; existing migration suites |
| Deactivation | Legacy deactivation drops its table (§Deactivation) | Pinnit retains data on deactivation; deletion is an explicit uninstall choice; documented as a safety improvement | docs/data-model.md data lifecycle section |
| Personal data | Not implemented in legacy | WP personal-data export/erase callbacks for authenticated records (paged export 100/page); guest clearing via `DELETE /pinnit/v1/items` + "Clear list" control; 30-day guest token retention documented | PrivacyTest; RestControllerTest clear route; list.test.jsx clear list |

### Deviations — approved by the user (4A gate cleared)

All four deviations below were reviewed and approved by the user; the Part B gate for Part A is satisfied.

### Post-closure decision: GD Mylist compatibility descoped

After Part A closed, the user descoped GD Mylist compatibility entirely (the legacy plugin is deprecated and unused since 2020). Consequences applied in the codebase:

- The `show_gd_mylist_btn` / `show_gd_mylist_list` shortcode aliases shipped in this part were removed. The `show_count` capability they carried was kept as a Pinnit feature: `[pinnit_list show_count="yes"]`.
- The migration importer (`includes/class-migration.php`, the `wp pinnit migrate-legacy` WP-CLI command, and the `pinnit_legacy_migration` option) was removed, including its settings mapping.
- The audit inventory ([04a-legacy-audit.md](04a-legacy-audit.md)) is retained as the behavioral reference for the functionality parity that Part A delivered and for [Part B](04b-FEATURE-COMPLETION.md).

The closure matrix above describes Part A as it stood at close; the shortcodes and migration rows are superseded by this decision.

1. Icon customization: legacy `add`/`remove`/`loading` icon class settings have no like-for-like equivalent. Pinnit ships local inline SVG and exposes CSS class hooks (`pinnit-button__icon`) instead of loading Font Awesome. Approval requested to keep this replacement.
2. Legacy list `print()` semantics: `[show_gd_mylist_list]` now returns output per WordPress shortcode conventions instead of printing directly. `echo`-style behavior is not reproduced.
3. Browser (Playwright) acceptance coverage for the new count/clear/login controls is deferred to Part B together with the fixture theme/plugin.
4. WooCommerce product journeys were not exercised end-to-end in CI (WooCommerce is not installable in the test environment); parity is verified via public-CPT equivalence.

## Gate

Do not begin Part B until every Part A matrix row has evidence and every deviation from feature parity has the user's explicit approval.
