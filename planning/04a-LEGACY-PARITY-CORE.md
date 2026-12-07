# Phase 4A — GD Mylist feature parity: core parity

Part A of the split [Phase 4](04-LEGACY-PARITY.md). It re-audits the legacy source and closes the core user-facing matrix rows: list lifecycle, content types, shortcodes, settings, migration, personal-data handling, and deactivation. The legacy integration surfaces (automatic insertion, theme hooks, AJAX adapters, markup/script bridge, legacy share entry points) follow in [Part B](04b-LEGACY-PARITY-INTEGRATIONS.md), which depends on this audit and these core flows.

## Prerequisites

Phases 0–3 are complete. Treat the GD Mylist checkout and its Phase 0 findings as behavioral evidence. Revalidate each behavior against the available legacy source and record the source version used; the exact WordPress.org-closed release has not been verified.

## Objective (Part A scope)

Make Pinnit a safe, supported replacement for the user-visible GD Mylist core features. Build a traceable parity matrix. For every legacy feature, record its old behavior, Pinnit behavior, implementation or replacement, and an automated acceptance test. Do not mark an item complete because a similarly named Pinnit feature exists.

## Matrix rows owned by this part

List lifecycle, content types, shortcodes, settings, migration, deactivation, and the personal-data export/erase behavior accepted in Phase 0. See the shared matrix in [Phase 4](04-LEGACY-PARITY.md).

## Parity work

- [ ] Re-audit the legacy source and list every user-visible flow, setting, shortcode attribute, theme hook, content filter, AJAX action/response, URL format, CSS/DOM selector, JavaScript data contract, and supported content type. Record uncertain or undocumented behavior separately and verify it against the code before promising it. Publish the inventory so Part B can close its rows against it.
- [ ] Match the core list lifecycle for logged-in users and guests: add, remove, existing/empty list, item count, guest enable/disable, and persistence across visits. Keep Pinnit's server-derived ownership and secure guest identity.
- [ ] Match content coverage for posts, pages, and WooCommerce products when WooCommerce is active. Test unsupported or unavailable post types and deleted/private content explicitly.
- [ ] Complete shortcode parity for `[show_gd_mylist_btn]` and `[show_gd_mylist_list]`, including `item_id`, `styletarget`, `echo`, `share_list`, `show_count`, defaults, loop behavior, and output/return semantics. Keep Pinnit shortcodes and the `pinnit/list` block working alongside aliases.
- [ ] Map legacy settings and list behavior: guest access, automatic button, add/remove/loading icons, Font Awesome option, share controls, and visible item count. Replace remote/broad icon loading with local assets while preserving an equivalent customization path. Settings that only matter to Part B surfaces (automatic insertion) may be recorded here and implemented in Part B.
- [ ] Verify explicit migration parity for authenticated lists and the matching browser-bound guest list, including settings that have a safe Pinnit equivalent. Preserve the legacy source on success and failure; never invoke the legacy deactivation callback as a migration step.
- [ ] Complete the accepted Phase 0 privacy behavior: implement and test WordPress personal-data export/erase callbacks for authenticated list records; give guests a clear way to erase their browser-bound list; document the guest retention/expiry rule.
- [ ] Preserve improvements in Pinnit's data lifecycle: deactivation retains data; permanent deletion remains an explicit uninstall choice. Treat this as a deliberate safety improvement over GD Mylist and document it in the compatibility notes.
- [ ] Add PHP, JavaScript, and browser acceptance coverage for each matrix row closed in this part, including legacy integrations exercised by a fixture theme/plugin. Add regressions for authorization, XSS-safe output, share privacy, and migration retries. Duplicate-rendering regressions belong to Part B with automatic insertion.

## Exit criteria (Part A)

- [ ] The legacy audit inventory is complete and published; every behavior promised in this part is verified against the source, with the source version recorded.
- [ ] Every core matrix row (lifecycle, content types, shortcodes, settings, migration, deactivation, personal-data export/erase) has an implemented equivalent and a passing acceptance test, or a user-approved replacement is recorded.
- [ ] Logged-in and matching-browser guest migrations are tested on representative real-shaped legacy data and are repeatable without changing the source.
- [ ] Personal-data export/erase and guest-list clearing requirements accepted in Phase 0 are implemented and tested.
- [ ] Security and privacy behavior stays enforced at Pinnit's server/API boundaries; no vulnerable legacy mechanism is reproduced.

## Gate

Do not begin Part B until every Part A matrix row has evidence and every deviation from feature parity has the user's explicit approval.
