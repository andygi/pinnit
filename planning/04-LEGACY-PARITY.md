# Phase 4 — GD Mylist feature parity

## Prerequisites

Phases 0–3 are complete. Treat the GD Mylist checkout and its Phase 0 findings as behavioral evidence. Revalidate each behavior against the available legacy source and record the source version used; the exact WordPress.org-closed release has not been verified.

## Objective

Make Pinnit a safe, supported replacement for the user-visible GD Mylist features and the integrations site owners rely on. “Feature-for-feature” means equivalent supported outcomes and integration points. It does not mean copying the legacy implementation, security flaws, data-loss behavior, or obsolete dependencies.

Build a traceable parity matrix. For every legacy feature or public integration, record its old behavior, Pinnit behavior, implementation or replacement, and an automated acceptance test. Do not mark an item complete because a similarly named Pinnit feature exists.

## Initial parity matrix

This is the starting gap list from the current GD Mylist source audit and the completed Phase 3 evidence. Phase 4 must verify every row against the source before closing it.

| Area | GD Mylist behavior/surface | Pinnit status at Phase 3 | Phase 4 target |
| --- | --- | --- | --- |
| List lifecycle | Logged-in and optional guest add/remove/list/count | Core flows exist; browser coverage exists for posts/guest and logged-in users | Verify parity for both identities, settings, counts, edge cases, and all supported content types |
| Content types | Posts, pages, WooCommerce products | Configurable public post types; product-specific browser journey not evidenced | Match and test posts/pages and active WooCommerce products |
| Shortcodes | `[show_gd_mylist_btn]` supports `item_id`, `styletarget`, `echo`; `[show_gd_mylist_list]` supports `share_list`, `show_count` | Aliases exist; list maps `share_list`, always displays count for non-empty lists, and ignores `show_count`; `styletarget`/`echo` not implemented | Verify arguments, defaults, in-loop behavior, output semantics, and equivalent supported styling |
| Automatic insertion | Optional `the_content` insertion on singular posts, excluding pages | Not implemented | Add the setting and duplicate-safe insertion with equivalent placement rules |
| Theme hooks | `gd_mylist_btn` and `gd_mylist_list` actions | Not implemented | Preserve hook names, arguments, priority, and equivalent output |
| AJAX consumers | `gd_add_mylist` / `gd_remove_mylist`, logged-in and nopriv, JSON `showRemove`/`showAdd` response shapes | Pinnit REST API exists; legacy AJAX adapters not implemented | Add compatibility endpoints/adapters with server-derived identity and CSRF protection |
| Markup/script extension | Legacy CSS classes/IDs, `myListData`, `myListButton{id}`, and selectors | React mount points and Pinnit markup are new; legacy contracts not implemented | Provide tested compatibility markup/data bridge without unsafe inline execution or `eval()` |
| Sharing | `?wish={id}`, `wish_{id}` form, and share links | Pinnit share tokens and `?pinnit_share=` work; legacy entry points not supported | Safely resolve/reject old links and match user-visible share actions without exposing owner IDs |
| Settings | Guest lists, automatic button, Font Awesome loading, add/remove/loading icon classes | Guest/sharing/content-type/uninstall controls exist; auto insertion and legacy icon settings absent | Match settings outcomes with local assets and clear controls |
| Migration | Import saved rows tied to WordPress users or guest cookie | Import core exists; guest/admin workflow and all mapped settings need parity verification | Test authenticated and matching-browser guest import, retries, source preservation, and results reporting |
| Deactivation | Legacy deactivation drops its table | Pinnit deliberately retains data | Keep retention as a documented safety improvement; do not reproduce data loss |

## Parity work

- [ ] Re-audit the legacy source and list every user-visible flow, setting, shortcode attribute, theme hook, content filter, AJAX action/response, URL format, CSS/DOM selector, JavaScript data contract, and supported content type. Record uncertain or undocumented behavior separately and verify it against the code before promising it.
- [ ] Match the core list lifecycle for logged-in users and guests: add, remove, existing/empty list, item count, guest enable/disable, and persistence across visits. Keep Pinnit's server-derived ownership and secure guest identity.
- [ ] Match content coverage for posts, pages, and WooCommerce products when WooCommerce is active. Test unsupported or unavailable post types and deleted/private content explicitly.
- [ ] Match automatic button insertion behavior and its enable/disable setting, including the legacy distinction between singular posts and pages. Prevent duplicate buttons when a shortcode or block is also present.
- [ ] Complete shortcode parity for `[show_gd_mylist_btn]` and `[show_gd_mylist_list]`, including `item_id`, `styletarget`, `echo`, `share_list`, `show_count`, defaults, loop behavior, and output/return semantics. Keep Pinnit shortcodes and the `pinnit/list` block working alongside aliases.
- [ ] Restore supported theme integration hooks `gd_mylist_btn` and `gd_mylist_list` with compatible arguments and output behavior, or provide a documented adapter with equivalent results.
- [ ] Provide compatibility adapters for `gd_add_mylist` and `gd_remove_mylist` AJAX actions, including expected response shapes and logged-in/guest flows. Derive identity on the server; ignore or reject client-supplied owner IDs and require appropriate CSRF protection.
- [ ] Preserve the practical styling and JavaScript extension points used by existing themes: legacy wrapper classes/IDs, `myListData` and `myListButton{id}` data contracts, and documented selectors. Implement a safe bridge without `eval()`, inline executable scripts, remote template fetches, or broad external assets.
- [ ] Support legacy share entry points (`?wish={id}` and the `wish_{id}` form) and the existing share actions where safe. Map legacy identifiers to Pinnit share handles without exposing owner IDs or granting writes. Define behavior for expired, unmappable, or revoked links and test it.
- [ ] Map legacy settings and list behavior: guest access, automatic button, add/remove/loading icons, Font Awesome option, share controls, and visible item count. Replace remote/broad icon loading with local assets while preserving an equivalent customization path.
- [ ] Verify explicit migration parity for authenticated lists and the matching browser-bound guest list, including settings that have a safe Pinnit equivalent. Preserve the legacy source on success and failure; never invoke the legacy deactivation callback as a migration step.
- [ ] Complete the accepted Phase 0 privacy behavior: implement and test WordPress personal-data export/erase callbacks for authenticated list records; give guests a clear way to erase their browser-bound list; document the guest retention/expiry rule.
- [ ] Preserve improvements in Pinnit's data lifecycle: deactivation retains data; permanent deletion remains an explicit uninstall choice. Treat this as a deliberate safety improvement over GD Mylist and document it in the compatibility notes.
- [ ] Add PHP, JavaScript, and browser acceptance coverage for each matrix row, including legacy integrations exercised by a fixture theme/plugin. Add regressions for authorization, CSRF, XSS-safe output, share privacy, migration retries, and duplicate rendering.
- [ ] Rerun Phase 0 performance scenarios after parity work. Keep assets conditional, list reads bounded, and query growth flat; record any measured tradeoffs against the legacy baseline.
- [ ] Write `docs/legacy-compatibility.md` with the completed matrix, setup examples, intentionally safer behavior, migration limits, and any deviation. Any feature that cannot be provided safely needs an explicit user decision before this phase closes.

## Exit criteria

- [ ] Every audited GD Mylist user feature and supported integration has an implemented equivalent and a passing acceptance test, or a user-approved replacement is recorded.
- [ ] Legacy shortcodes, theme hooks, automatic insertion, AJAX consumers, styling/script integrations, supported post types, settings, and share entry points are covered by the compatibility matrix.
- [ ] Logged-in and matching-browser guest migrations are tested on representative real-shaped legacy data and are repeatable without changing the source.
- [ ] Personal-data export/erase and guest-list clearing requirements accepted in Phase 0 are implemented and tested.
- [ ] Security and privacy behavior stays enforced at Pinnit's server/API boundaries; no vulnerable legacy mechanism is reproduced.
- [ ] Phase 0 performance baselines are rechecked and agreed thresholds remain satisfied.
- [ ] Compatibility guidance accurately states what existing GD Mylist site owners must change, if anything.

## Gate

Do not begin Phase 5 until every matrix row has evidence and every deviation from feature parity has the user's explicit approval.
