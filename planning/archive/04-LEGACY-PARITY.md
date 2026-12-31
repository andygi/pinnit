# Phase 4 — GD Mylist feature parity

> **Status: revised by user decision.** Part A ([04a](04a-LEGACY-PARITY-CORE.md)) is complete with user-approved deviations. GD Mylist compatibility was subsequently descoped: the legacy plugin is deprecated and unused since 2020, so the legacy integration surfaces this phase promised (theme hooks under `gd_mylist_*` names, `gd_add_mylist`/`gd_remove_mylist` AJAX adapters, the `myListData`/`myListButton{id}` markup bridge, `?wish={id}` share entry points, and the migration tooling) will not be built, and Part A's shipped shims (`show_gd_mylist_*` shortcode aliases, migration importer) were removed. The remaining work continues as [Phase 4B — Pinnit feature completion](04b-FEATURE-COMPLETION.md): automatic button insertion, Pinnit-native theme hooks, deferred browser coverage, and the performance recheck. The original phase text below is kept as history; the audit in [04a-legacy-audit.md](04a-legacy-audit.md) remains the behavioral reference. (overview)

Phase 4 is executed in two ordered parts. This document holds the shared objective, prerequisites, and the traceable parity matrix; each part carries its own work items, exit criteria, and gate.

- [Part A — Core parity](04a-LEGACY-PARITY-CORE.md)
- [Part B — Legacy integration surfaces](04b-LEGACY-PARITY-INTEGRATIONS.md)

## Prerequisites

Phases 0–3 are complete. Treat the GD Mylist checkout and its Phase 0 findings as behavioral evidence. Revalidate each behavior against the available legacy source and record the source version used; the exact WordPress.org-closed release has not been verified.

## Objective

Make Pinnit a safe, supported replacement for the user-visible GD Mylist features and the integrations site owners rely on. “Feature-for-feature” means equivalent supported outcomes and integration points. It does not mean copying the legacy implementation, security flaws, data-loss behavior, or obsolete dependencies.

Build a traceable parity matrix. For every legacy feature or public integration, record its old behavior, Pinnit behavior, implementation or replacement, and an automated acceptance test. Do not mark an item complete because a similarly named Pinnit feature exists.

## Initial parity matrix

This is the starting gap list from the current GD Mylist source audit and the completed Phase 3 evidence. Both parts must verify every assigned row against the source before closing it. Rows are assigned to parts as follows: Part A owns list lifecycle, content types, shortcodes, settings, migration, and deactivation; Part B owns automatic insertion, theme hooks, AJAX consumers, markup/script extension, and legacy share entry points. The personal-data export/erase row is owned by Part A; acceptance coverage, performance recheck, and the compatibility document span both parts and close in Part B.

| Area | GD Mylist behavior/surface | Pinnit status at Phase 3 | Phase 4 target | Part |
| --- | --- | --- | --- | --- |
| List lifecycle | Logged-in and optional guest add/remove/list/count | Core flows exist; browser coverage exists for posts/guest and logged-in users | Verify parity for both identities, settings, counts, edge cases, and all supported content types | A |
| Content types | Posts, pages, WooCommerce products | Configurable public post types; product-specific browser journey not evidenced | Match and test posts/pages and active WooCommerce products | A |
| Shortcodes | `[show_gd_mylist_btn]` supports `item_id`, `styletarget`, `echo`; `[show_gd_mylist_list]` supports `share_list`, `show_count` | Aliases exist; list maps `share_list`, always displays count for non-empty lists, and ignores `show_count`; `styletarget`/`echo` not implemented | Verify arguments, defaults, in-loop behavior, output semantics, and equivalent supported styling | A |
| Automatic insertion | Optional `the_content` insertion on singular posts, excluding pages | Not implemented | Add the setting and duplicate-safe insertion with equivalent placement rules | B |
| Theme hooks | `gd_mylist_btn` and `gd_mylist_list` actions | Not implemented | Preserve hook names, arguments, priority, and equivalent output | B |
| AJAX consumers | `gd_add_mylist` / `gd_remove_mylist`, logged-in and nopriv, JSON `showRemove`/`showAdd` response shapes | Pinnit REST API exists; legacy AJAX adapters not implemented | Add compatibility endpoints/adapters with server-derived identity and CSRF protection | B |
| Markup/script extension | Legacy CSS classes/IDs, `myListData`, `myListButton{id}`, and selectors | React mount points and Pinnit markup are new; legacy contracts not implemented | Provide tested compatibility markup/data bridge without unsafe inline execution or `eval()` | B |
| Sharing | `?wish={id}`, `wish_{id}` form, and share links | Pinnit share tokens and `?pinnit_share=` work; legacy entry points not supported | Safely resolve/reject old links and match user-visible share actions without exposing owner IDs | B |
| Settings | Guest lists, automatic button, Font Awesome loading, add/remove/loading icon classes | Guest/sharing/content-type/uninstall controls exist; auto insertion and legacy icon settings absent | Match settings outcomes with local assets and clear controls | A |
| Migration | Import saved rows tied to WordPress users or guest cookie | Import core exists; guest/admin workflow and all mapped settings need parity verification | Test authenticated and matching-browser guest import, retries, source preservation, and results reporting | A |
| Deactivation | Legacy deactivation drops its table | Pinnit deliberately retains data | Keep retention as a documented safety improvement; do not reproduce data loss | A |

The legacy share entry points (`?wish={id}`, `wish_{id}` form) are Part B, but the existing Pinnit share behavior they build on is verified in Part A as part of lifecycle parity.

## Overall gate

Do not begin Phase 5 until both parts are complete: every matrix row has evidence and every deviation from feature parity has the user's explicit approval. Part A's gate must be satisfied before Part B starts.
