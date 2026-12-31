# Phase 0 findings — local legacy audit

**Status:** partial; source inventory only. This records facts observed in the current checkout on 2026-12-06. It does not establish which exact version was reviewed or closed by WordPress.org, and it does not attribute any closure to these findings.

## Repository baseline

- Current checkout is the existing `gd-mylist` repository, on branch `master`, with origin `https://github.com/andygi/gd-mylist.git`; latest local commit is `5d83c4d` (`update README and update husky`).
- The legacy repository ignores its local `.codex/` planning directory and `AGENTS.md`. These plan documents are published here under `planning/`; the legacy repository remains untouched.
- This confirms why the new project must use a separate clean Git repository. Do not change this checkout's remote or push Pinnit code here.

## Legacy data and identity surfaces

| Surface | Observed legacy value/behavior | Migration implication to decide |
| --- | --- | --- |
| Database table | `$wpdb->prefix . 'gd_mylist'` | Import only after validating table/schema and selected site's prefix.
| Columns | `id` auto increment; `item_id` and `user_id` are `varchar(15)`; `insert_date` timestamp | Check malformed IDs and duplicate `(user_id,item_id)` rows before new constraints.
| Index/engine | Primary key on `id`; index only on `item_id`; MyISAM, `utf8`; no owner/item unique constraint | Decide whether/how to transform storage and charset; test migration at scale.
| Stored setting | Option key `gd_mylist_settings`; defaults include anonymous access, automatic button, Font Awesome, icon classes | Map supported settings explicitly; do not copy all options blindly. Admin registers several individual setting fields too, so inspect real option rows during migration design.
| Guest identity | Cookie `gb_mylist_guest`, set for 30 days; code generates a guest ID using `rand()` | Define whether Pinnit imports guest-owned rows at all; do not trust this cookie as a secure Pinnit credential.
| Logged-in identity | Current WordPress user ID | Preserve ownership only when mapping rules are verified.
| Deactivation/uninstall | Deactivation drops `gd_mylist`; `lib/uninstall.php` contains invalid-looking SQL and is not registered from the bootstrap | Do not deactivate the legacy plugin during migration tests on valuable data. Design retention and explicit uninstall separately.

## Public integration and user flows

- Shortcodes: `[show_gd_mylist_btn]` (optional `item_id`) and `[show_gd_mylist_list]` (options `share_list`, `show_count`).
- Theme actions: `gd_mylist_btn` and `gd_mylist_list`; automatic content integration uses `the_content` filter.
- AJAX actions: `gd_add_mylist` and `gd_remove_mylist`, each registered for logged-in and nopriv requests. The browser sends `itemId`, `userId`, and a `gd_mylist` nonce. The PHP handlers accept the posted owner ID. A nonce alone does not establish ownership.
- Guest cookie identity is used when anonymous lists are enabled; saved list reads include only published posts. The documented item types include posts/pages and WooCommerce products.
- Share URLs accept a `?wish={id}` parameter; the code also parses `wish_{id}` from the request URI. Template links expose the list identifier in social/share URLs. The intended privacy/guest-sharing semantics need a product decision.
- Frontend selectors/global IDs include `.js-item-mylist`, `.js-gd-add-mylist`, `.js-gd-remove-mylist`, `.gd-mylist-box`, `#mylist_btn_{id}`, `#myList_list`, and `myListData` / `myListButton{id}` globals. CSS/template integrations should be considered only if the product promises compatibility.
- Settings page is under `Settings > GD Mylist`; controls cover guest access, automatic button insertion, Font Awesome loading, and add/remove/loading icon classes.

## Implementation and operational observations

- Current bootstrap header says version `1.1.1`; `readme.txt` stable tag says `1.1.1`, requires WordPress `3.9.0` and PHP `5.6.32`, and says tested through WordPress `5.6`. Travis lists PHP `5.6`, `7.0`, `7.1`, and `7.2`. These are legacy declarations, not recommendations for Pinnit.
- `package.json`/lock are npm-era (`package-lock.json`, lockfile v2). Locked direct JS packages observed: Font Awesome Free `5.15.4`, Gulp `4.0.2`, gulp-clean-css `4.3.0`, gulp-copy `4.0.1`, gulp-rm `2.0.0`, gulp-uglify `3.0.2`, Husky `7.0.2`, lodash.template `4.5.0`. Handlebars `4.0.12` is vendored in `lib/`. PHPUnit lock is `7.0.0`. This is an inventory only; no current advisory/license scan was run.
- The package metadata declares ISC while the plugin readme says GPLv2 or later; there is no top-level LICENSE file. The intended Pinnit license and the provenance/license terms for all retained assets/libraries must be confirmed.
- `gd-mylist.php` defines unnamespaced global classes/constants and has no direct-access guard. The JS reads per-button globals with `eval()` and fetches templates at runtime. Asset registration/enqueueing is hooked to `init`; verify exact page impact with a running site before making performance claims.
- The add/remove DB queries use `$wpdb->prepare()`, while `gd_dbQuery::isInMylist()` concatenates item/user values into SQL. This is a source observation, not a conclusion about the closure reason.

## Open evidence and decisions

- **Closure status:** user confirms GD Mylist is closed and says no further closure details are needed. We have no closure notice or verified cause/release and will not make cause-specific claims. No Plugin Team message has been sent.
- **Listing relationship:** Pinnit is planned as a separate new product. Do not describe it as a fix, continuation, or endorsed successor to GD Mylist. Revisit Plugin Team guidance only if a continuity claim or submission-policy question becomes necessary.
- **Identity:** user confirmed display name **Pinnit** and created `https://github.com/andygi/pinnit`. A read-only `git ls-remote --heads` check initially found no branch refs. Planning documents are now published on `main`; the local checkout is `/Users/test/lavori/github/pinnit/pinnit-repo/`. The WordPress.org slug (`pinnit` is only a candidate), account ownership, and license remain unconfirmed. A public search surfaced an unrelated GitHub repository named `pinnit` under another owner ([msasikanth/pinnit](https://github.com/msasikanth/pinnit)); this does not conflict with the user-provided `andygi` URL. The public search did not establish WordPress.org slug availability. WordPress.org generates its proposed slug from the plugin header name and presents it during ZIP submission; the proposed slug can be changed once before review starts if the control is available. See the [Add Plugin page](https://wordpress.org/plugins/developers/add/) and [Plugin Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/). Use `pinnit` provisionally for code and ZIP preparation, then confirm/change it before review.
- **Accepted defaults:** optional guest lists, read-only sharing, user-initiated migration, posts/pages plus WooCommerce only when installed, data retained on deactivation, and permanent uninstall cleanup only by explicit choice. These choices do not settle migration of guest-owned rows.
- **Accepted foundation defaults:** single-site v1; WordPress 6.6+; PHP 8.3+; target GPL-2.0-or-later pending rights review; migrate a guest list only from the current browser with its matching legacy cookie, with no bulk guest import.
- **Recorded privacy defaults:** implement WordPress exporter/eraser integration for authenticated list records; avoid analytics and remote assets; let guests clear their browser-bound list; document retention/sharing before release. Guest data expiry and the exact erasure contract still require implementation design and user-facing privacy copy.
- **Initial compatibility direction (superseded 2026-12-07):** Phase 0 first limited compatibility to `[show_gd_mylist_btn]` and `[show_gd_mylist_list]`. The user subsequently expanded the goal to a full, safe, tested replacement for all audited GD Mylist features and integrations. Phase 4 now owns the parity matrix, including theme hooks, automatic insertion, AJAX, markup/JavaScript extension points, share URLs, settings, and migration. No unsafe legacy implementation detail is to be copied.
- **Database baseline:** MySQL 8.4 or MariaDB 10.11 for the initial test matrix, based on the current WordPress.org recommended requirements. This is a conservative test baseline, not a claim that WordPress cannot run on older databases; recheck before release.
- **Runtime/tool availability (2026-12-06):** Node.js `v26.13.1`, pnpm `12.21.0`, Docker CLI/server `29.10.1`, `@wordpress/env` `12.3.0`, and PHP `8.3.37` inside wp-env. Docker Hub initially rejected the saved credentials; after the user signed out/in, the image pull and environment startup succeeded. The pinned WordPress 6.6.2 / PHP 8.3 / MariaDB 10.11 environment is running; `autoPort` selected `http://localhost:8889` in this session (check `pnpm env:status` because the port can vary). The verified WP-CLI core version is 6.6.2; GD Mylist 1.1.1 and the Pinnit scaffold are active.
- **Synthetic legacy baseline (2026-12-06):** Created 100 published synthetic posts, 100 legacy list rows for guest ID `900000000000001`, one row for guest ID `900000000000002`, and one list row for admin user `1` in the disposable wp-env database. Page ID 105 contains `[show_gd_mylist_btn]` and `[show_gd_mylist_list]`. Enabled `SAVEQUERIES` and a wp-env-only MU plugin that reports SQL count in `X-Pinnit-Query-Count`; this diagnostic is not loaded in production.

| Flow | Result | HTML bytes | Browser transfer bytes | SQL queries | Median browser timing |
| --- | --- | ---: | ---: | ---: | --- |
| Guest list, 1 item | HTTP 200 | 68,881 | 642,677 | 23 | DOMContentLoaded 115 ms; load 139 ms; network idle 671 ms |
| Guest list, 100 items | HTTP 200 | 101,541 | 644,178 | 221 | DOMContentLoaded 146 ms; load 166 ms; network idle 698 ms |
| Guest add AJAX | HTTP 200 | 122 | — | 6 | Returned `showRemove` |
| Guest remove AJAX | HTTP 200 | 116 | — | 6 | Returned `showAdd` |
| Authenticated list page | HTTP 200 | 76,170 | 689,927 | 33 | Load 143 ms; network idle 786 ms |
| Automatic button on a post | HTTP 200 | 96,152 | 696,897 | 36 | Load 190 ms; network idle 782 ms |
| GD Mylist settings page | HTTP 200 | 40,319 | 317,546 | 28 | Load 149 ms; network idle 745 ms |

Each small/large guest measurement is the median of five fresh headless Chromium contexts. The 100-item list adds 198 SQL queries over the one-item list for 99 extra records (about two extra queries per row). The browser transfers 1.5 KB more for the 100-item page than the one-item page; both load two Twenty Twenty-Four theme fonts. The largest uncompressed response bodies were the theme Inter font (326,628 bytes), WordPress jQuery (285,334 bytes), the theme Cardo font (146,060 bytes), WordPress Interactivity (97,913 bytes), and GD Mylist Handlebars (75,285 bytes).

These are local Docker/Apache and headless Chromium snapshots, not production benchmarks. Query counts include `SAVEQUERIES` overhead; timing varies by host and warm-up. The wp-env database contains synthetic data only.
- **Verification strategy:** pnpm-only JavaScript tooling (`@wordpress/env` and Playwright); PHP syntax lint runs locally through wp-env when host PHP 8.3+ is absent. GitHub Actions now checks frozen pnpm installation, JavaScript/PHP syntax, Composer metadata, package advisories, and dependency license inventory. Add PHPUnit, PHPCS/WordPress Coding Standards, and a production bundler as implementation sources and requirements are established. Dependabot uses GitHub's `npm` ecosystem identifier for pnpm lockfiles ([GitHub documentation](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference#package-ecosystem)); project commands remain pnpm-only.
- **Dependency audit (2026-12-06):** the first pnpm audit found 4 high and 9 moderate advisories in `@wordpress/env` transitive packages. Added exact pnpm workspace overrides for `glob` 14.0.6, `isomorphic-git` 1.38.8, `minimatch` 11.0.10, `qs` 6.17.1, and `ws` 8.23.1. A subsequent `pnpm audit --audit-level=high` reported no known vulnerabilities. The frozen lockfile passes pnpm supply-chain policy checks.
- **License inventory:** pnpm inventoried 322 installed packages: 251 MIT, 23 GPL-2.0-or-later, 8 Apache-2.0, 8 BlueOak-1.0.0, 20 ISC, 5 BSD-3-Clause, and the remaining identified dual/BSD/Python licenses. Two transitive packages lack package.json license metadata; their bundled LICENSE files state GPL-2.0-only and are explicitly recorded in the inventory script. All dependencies are development tools; no JavaScript runtime dependency is currently included in Pinnit.
- **Baseline measurements:** synthetic guest, authenticated, AJAX, settings, SQL counts, browser asset transfers, and repeatable browser timings are captured above. The scaffold has no wishlist flows to benchmark; compare Pinnit behavior after those features exist.
- **Dependency/license/security audit:** no package/library/asset is approved for Pinnit reuse by default. Check current advisories, maintenance, supported runtimes, and license/provenance for every chosen dependency or reused legacy asset; the legacy inventory is not evidence that any package is safe, unsafe, or legally reusable.
- **New repository:** the user-created GitHub remote now contains the plan and initial plugin scaffold. The local checkout is `/Users/test/lavori/github/pinnit/pinnit-repo/`.

## User-approved product defaults

The user accepted these defaults on 2026-12-06:

- Guest lists are optional.
- Shared lists are read-only.
- Legacy migration is user-initiated.
- Supported content is posts/pages, with WooCommerce products when WooCommerce is installed.
- Deactivation preserves saved data.
- Permanent data removal happens only through an explicit uninstall choice.

Guest-row migration and privacy/export/erase behavior still need a defined contract.

## Compatibility research snapshot

- WordPress documents `createRoot` in `@wordpress/element` as introduced in WordPress 6.2.0. If Pinnit relies on that API for React mounts, 6.2 is a technical floor for that API, not an automatically selected support minimum. See the [@wordpress/element reference](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-element/).
- WordPress.org currently recommends PHP 8.3+ and MySQL 8.4/MariaDB 10.11+. The selected Pinnit database test baseline follows those database recommendations; it is not a claim that older versions cannot run WordPress. See [WordPress requirements](https://wordpress.org/about/requirements/) and the [WordPress compatibility table](https://make.wordpress.org/hosting/handbook/compatibility/).
- No minimum WordPress/PHP/database matrix has been selected. Choose the supported minimum separately from the recommended production environment, then test the minimum and current combinations. Recheck these sources before release.

## Accepted v1 foundation defaults

The user accepted these defaults on 2026-12-06:

- Single-site support for v1.
- WordPress 6.6+ and PHP 8.3+.
- GPL-2.0-or-later as the target license, subject to confirming rights/provenance for any reused code and assets.
- Import a guest list only when the current browser presents the matching legacy cookie; do not bulk-import guest lists.
