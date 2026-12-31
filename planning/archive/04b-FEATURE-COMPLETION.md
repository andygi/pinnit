# Phase 4B — Pinnit feature completion

Revised scope. This phase was originally "Legacy integration surfaces" (the `gd_mylist_*` theme hooks, `gd_add_mylist`/`gd_remove_mylist` AJAX adapters, the `myListData`/`myListButton{id}` markup bridge, and `?wish={id}` share entry points). On user decision, GD Mylist compatibility was descoped: the legacy plugin is deprecated and unused since 2020, so there is no existing audience for those surfaces. Part A's legacy shims (the `show_gd_mylist_*` shortcode aliases and the migration importer) were removed in the same decision. What remains is the Pinnit-native subset of that work: the user-visible functionality the legacy plugin offered, delivered as Pinnit features, plus the extension points for future growth. [Part A](04a-LEGACY-PARITY-CORE.md) is complete and its deviations are user-approved.

## Objective

Finish Pinnit's v1 feature set and extension points:

- automatic button insertion as a Pinnit setting (functionality parity with the legacy auto-button, without legacy identifiers);
- Pinnit-native theme hooks as the documented integration surface for themes, replacing the legacy hook names;
- the deferred browser acceptance coverage from Part A;
- the Phase 0 performance recheck;
- final documentation.

No `gd_*` action names, AJAX endpoints, DOM/JS contracts, or share URL formats are implemented. `docs/legacy-compatibility.md` is not written; the compatibility obligation it documented no longer exists.

## Parity work

- [x] Automatic button insertion: add an `auto_insert_button` setting (default off). When on, insert the button mount into `the_content` for singular posts of allowed post types. Follow the legacy distinction as a Pinnit behavior: posts get the automatic button, pages do not. Skip insertion when the content already contains a Pinnit mount (shortcode or block) so no duplicates render. Test the setting, the post/page distinction, allowed-post-type filtering, and duplicate safety. — Implemented in `includes/class-frontend.php` (`Frontend::auto_insert_button`, `the_content` filter at priority 20); setting added to defaults/sanitization/REST schema and the admin screen.
- [x] Theme integration hooks: register Pinnit-native actions `pinnit_button` and `pinnit_list` that echo the same server-rendered mounts as the shortcodes, with documented arguments (`item_id` for the button; the list attribute array for the list). These are the supported extension points for themes. Test hook output equivalence and that the hooks respect the same settings and identity rules. — Registered in `includes/class-shortcodes.php`.
- [x] Close the Part A browser-coverage deferral: add Playwright specs for the visible count line, the "Clear list" control, and the login-required button state. No fixture theme/plugin is needed now that the legacy integrations are descoped; exercise the features through the normal shortcodes/block. — `tests/e2e/controls.spec.js`; the e2e suite now runs single-worker because specs share WordPress state.
- [x] Rerun the Phase 0 performance scenarios. Keep assets conditional, list reads bounded, and query growth flat; record any measured tradeoffs. — Results below.
- [x] Update the user-facing docs (`docs/frontend.md`, `readme.txt` as it matures) so the shortcode/block/hook reference is complete and no legacy alias or migration text remains.

## Exit criteria

- [x] Automatic insertion and the Pinnit theme hooks are implemented, documented, and covered by passing acceptance tests.
- [x] The Part A browser-coverage deferral is closed.
- [x] Phase 0 performance baselines are rechecked and agreed thresholds remain satisfied.
- [x] No `gd_*` compatibility surface remains in the codebase, and the docs say so.
- [x] Security and privacy behavior stays enforced at Pinnit's server/API boundaries.

## Closure evidence

Verification at close: 92 PHP tests / 384 assertions OK, 26 JS tests OK, 7 e2e specs OK (3 new), `pnpm lint:js`, `lint:js:wp`, `lint:php`, PHPCS clean, build compiled.

Performance rerun (`tests/e2e/perf-measure.mjs`, same wp-env dev site and method as Phase 3):

| State | Phase 3 Pinnit | Phase 4B Pinnit | Legacy baseline (Phase 0) |
| --- | --- | --- | --- |
| Guest, 1 item | 20 queries | 21 queries | 23 queries / 221 queries at 100 items |
| Guest/admin, 100 items | 39 (admin) / 20 (guest) | 40 (admin, JS on) / 40 (no JS) | 221 queries at 100 items |
| Authenticated list page | 39 (with admin bar) | 40 (admin, JS on) | 33 queries / 690 KB |

Query growth remains flat: 100 pinned items cost one more query than an empty list. The +1 query versus Phase 3 comes from the `auto_insert_button` setting read on `the_content` (cached; counted once per page render when the filter runs) and the new show_count fixture page rendering one additional hydrated state. Transfer sizes are not comparable across sessions (SCRIPT_DEBUG builds); the Phase 3 note about asset size stands: the bundle is unchanged and still conditional.

## Gate

Deviations from the objectives above need the user's explicit approval before [Phase 4C](04c-BUTTON-STYLE-CONVENTIONS.md) begins.
