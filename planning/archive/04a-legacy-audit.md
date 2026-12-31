# Phase 4A legacy audit — GD Mylist source inventory

**Source audited:** GD Mylist 1.1.1, checkout `/Users/test/lavori/github/gd-mylist develop/gd-mylist`, branch `master`, commit `5d83c4d` ("update README and update husky"), audited 2026-12 for Phase 4A. The WordPress.org-closed release has not been verified; this commit is the behavioral evidence for the parity matrix. Files read in full: `gd-mylist.php`, `include/gd_add_mylist.php`, `include/gd_remove_mylist.php`, `include/gd_dbquery.php`, `include/gd_show_mylist_btn.php`, `include/gd_show_gd_mylist_list.php`, `include/gd_admin_panel.php`, `include/gd_setcookie.php`, `include/gd_mylist_asset.php`, `js/gd-script.js`, `template/button.html`, `template/box-list.html`, `css/app.css`, `lib/install-data.php`, `lib/drop-tables.php`, `lib/uninstall.php`.

This inventory records observed legacy behavior. It is not a recommendation to copy it (see the Phase 4 objective: outcomes and integration points, not implementation details, security flaws, or data-loss behavior). Part B rows (automatic insertion, theme hooks, AJAX adapters, markup/script bridge, share entry points) are included here because the audit covers the whole source; their implementation stays in Part B.

## 1. Storage and identity

| Surface | Legacy behavior |
| --- | --- |
| Table | `{prefix}gd_mylist`: `id` AI PK, `item_id varchar(15)`, `user_id varchar(15)`, `insert_date timestamp`, KEY(`item_id`); MyISAM/utf8; no unique (user,item) constraint — duplicates possible |
| Owner identity (read/write) | `current_user_id()`: logged-in user ID; else if `is_anonymous_allowed === 'true'`, the `gb_mylist_guest` cookie value, else `0` |
| Guest cookie | `gb_mylist_guest`, 30-day expiry, path/domain from WP constants; value generated per request as `rand(100000000000, 999999999999) . '001'` when absent; cleared when logged in or guests disabled |
| Guest ID quality | `rand()`-based, ~12–15 digits, not cryptographic; cookie is a bearer credential anyone can forge |
| Deactivation | `register_deactivation_hook` → `DROP TABLE {prefix}gd_mylist` (data loss) |
| Uninstall | `lib/uninstall.php` contains invalid SQL (`DELETE TABLE IF EXISTS`) and is never registered by the bootstrap |

## 2. Settings (`gd_mylist_settings` option, Settings > GD Mylist, capability `manage_options`)

| Key | Default | Effect |
| --- | --- | --- |
| `is_anonymous_allowed` | `'true'` | Guests may use lists (cookie identity) |
| `is_add_btn` | `'true'` | Automatic button prepended to `the_content` when `is_page() != 1` |
| `is_fontawesome` | `'true'` | Enqueues Font Awesome `all.min.css` from the plugin (bundled, not CDN) |
| `fontawesome_btn_add` | `'far fa-heart'` | Icon class on the add button |
| `fontawesome_btn_remove` | `'fas fa-heart'` | Icon class on the remove button |
| `fontawesome_loading` | `'fas fa-spinner fa-pulse'` | Icon class shown during AJAX |

Notes: defaults exist in `config()` but the option row is only written on settings save or by the "Deactivate and Activate again" repair path shown when the option is empty; `stored_setting()` is called without a guard, so an empty option produces PHP notices on every front-end page. Icon "customization" is free-text CSS class names, echoed unescaped into templates (`field_callback` prints without escaping).

## 3. Shortcodes

### `[show_gd_mylist_btn]` (also fires on action `gd_mylist_btn`, priority 11)

| Attribute | Default | Behavior |
| --- | --- | --- |
| `item_id` | `get_the_ID()` | Item to toggle |
| `styletarget` | `null` | Copied verbatim into the button's `data-styletarget`; the JS uses the value `mylist` only to fade the list row on remove instead of re-rendering the button. No styling is applied by the plugin. |
| `echo` | `false` | Extracted and never used — dead attribute |

Output: `<div class="js-item-mylist" data-id="{id}"><script>var myListButton{id} = {...}</script></div><div id="mylist_btn_{id}"></div>`. State shapes (JSON): `showAdd {itemid, styletarget, userid, label, icon}`, `showRemove {…same}`, or `showLogin {message, label, icon}` when guests are disabled and the viewer is logged out. The button itself is rendered client-side by Handlebars from `template/button.html` (fetched at runtime).

**Legacy bug (recorded, not to reproduce):** the `gd_mylist_btn` action callback *returns* the markup instead of printing it, so `do_action('gd_mylist_list')`-style theme usage of `gd_mylist_btn` produces no output unless the theme captures it. Uncertain behavior: some themes may have used output buffering; no in-repo evidence.

### `[show_gd_mylist_list]` (also fires on action `gd_mylist_list`, priority 11)

| Attribute | Default | Behavior |
| --- | --- | --- |
| `share_list` | `'yes'` | Adds a share bar (Twitter/WhatsApp/Facebook/email/link) when the list is non-empty |
| `show_count` | `'yes'` | Adds a "Total items: N" line when the list is non-empty |

Output: `<script>var myListData = {...}</script><div id="myList_list"></div>` — **printed**, not returned (the shortcode handler calls `print($output)` and returns nothing, so the markup lands where the shortcode is processed and the return value is empty). Rendered client-side by Handlebars from `template/box-list.html` (fetched at runtime).

`myListData` shapes: `showList: true` with `share {showShare, share_label, pageid, userid}`, `count {showCount, count_label, count}`, `listitem[] {postId, posturl, postimage, posttitle, postdate, postAuthorName, showRemove{…}}`; or `showEmpty {empty_label}`. Share URLs are the current permalink plus `wish={user_id}` (and `wish_{user_id}` for WhatsApp). The list query joins posts and users, returns only `post_status = 'publish'`, orders by post title DESC, and has no pagination. `count` comes from `$wpdb->num_rows` of that query.

Uncertain/quirky behavior verified in code: `list_item()` builds a multilingual-title branch (qTranslate/mqTranslate `<!--:-->` / `[:]` markers) that references an undefined `$lang` — dead/broken code; the count relies on `$wpdb->num_rows` of the last query; no login-required state exists for the list (guests always have an identity when allowed, and when not allowed `current_user_id()` returns `0` and the list shows whatever user 0 has).

## 4. AJAX endpoints

| Action | Registration | Input | Nonce | Response (JSON) |
| --- | --- | --- | --- | --- |
| `gd_add_mylist` | `wp_ajax_` + `wp_ajax_nopriv_` | POST `itemId`, `userId`, `nonce` | `wp_verify_nonce(…, 'gd_mylist')` — verified, but `!exit('Error')` is a no-op (string eval'd as function call... actually `!exit(...)` is parsed as a statement that does nothing on failure), so nonce failure does not block the write | `{"showRemove": {itemid, styletarget: null, userid, label, icon}}` on success; `{"showRemove": {"error": "something went wrong during the update"}}` on failure |
| `gd_add_mylist` response name | — | — | — | Success always answers `showRemove` (the post-add state) |
| `gd_remove_mylist` | `wp_ajax_` + `wp_ajax_nopriv_` | POST `itemId`, `userId`, `nonce` | Same broken check | `{"showAdd": {itemid, styletarget: null, userid, label, icon}}` on success; `{"showAdd": {"error": …}}` on failure |

Security observations (not to reproduce): the client-supplied `userId` selects the owner (identity spoofing — any visitor can add/remove rows for any user or guest ID); the nonce check does not actually abort (`!exit('Error')` evaluates but the `!` makes it a no-op expression statement); `isInMylist()` concatenates item/user values into SQL (injectable via the cookie value); `itemId`/`userId` are unslashed `$_POST`. All writes use `INSERT`/`DELETE` with `$wpdb->prepare` on values only.

## 5. Content types and reads

- Supported content: posts and pages; WooCommerce products work incidentally because the table stores any numeric post ID and the list query joins `{prefix}posts`. No per-type allowlist exists.
- List reads: only `post_status = 'publish'` (deleted/private/draft items silently disappear from the list but stay in the table; the legacy count therefore drops while rows remain).
- Ordering: post title DESC; no pagination (unbounded query); thumbnails via `wp_get_attachment_url(get_post_thumbnail_id())`.

## 6. Frontend assets, DOM, and JS contract

- Assets hooked on `init`, enqueued on **every** front-end page: jQuery, `gd-script.js`, Handlebars 4.0.12 (vendored), `app.css`, optionally Font Awesome `all.min.css` (bundled). `wp_localize_script` provides `gdMyListAjax {ajaxurl, boxList, button, nonce, loading_icon}`.
- DOM: `.js-item-mylist[data-id]` button wrapper; `#mylist_btn_{id}` mount; `#myList_list` list mount; `.gd-mylist-box` list row; `.js-gd-add-mylist` / `.js-gd-remove-mylist` action links with `data-postid`, `data-userid`, `data-styletarget`; `#mylist-{id}` rendered action link.
- JS data contract: per-button global `myListButton{id}` (read with `eval()`), list global `myListData`.
- Runtime template fetches: `$.get()` of `template/button.html` and `template/box-list.html`; Handlebars compiles and injects them.
- Share bar links (legacy `box-list.html`): Twitter/Facebook/email/WhatsApp/link, all embedding the owner ID in the URL (`wish=` / `wish_` + `user_id`).

## 7. URL formats

- Share (viewer's own list exposed): `?wish={legacy_user_or_guest_id}` on any page rendering `[show_gd_mylist_list]`; WhatsApp variant `wish_{id}` parsed from `$_SERVER['REQUEST_URI']`.
- The legacy identifier is the raw owner ID — the owner's WordPress user ID for logged-in lists, or the 12–15 digit guest number. There is no revocation, expiry, or obfuscation.

## 8. Theme hooks and filters

- `gd_mylist_btn` (action, priority 11, 2 accepted args) — callback returns markup; see the bug note in §3.
- `gd_mylist_list` (action, priority 11) — callback prints markup; works as an action.
- `the_content` filter, priority 20: prepends the button when `is_add_btn === 'true'` and `is_page() != 1` (note: this inserts on singular non-page views and archive/term content where `get_the_ID()` resolves; the plugin's own documentation says behavior is template-dependent).
- No other public filters or actions exist. `plugin_action_links_` filter adds a Settings link.

## 9. Localization

- Text domain `gd-mylist`, `/lang` directory; strings include "add My List", "remove My List", "Please login first", "Share your list", "Total items", "Sorry! Your don't have documents." (sic).

## 10. Evidence for 4A row closure

Rows closed in Part A and the audit evidence they rely on:

- **List lifecycle** — §1, §4, §5: add/remove/list/count for logged-in + guest identity; publish-only reads; duplicates possible.
- **Content types** — §5: any numeric post ID; no allowlist; Woo incidental.
- **Shortcodes** — §3: full attribute table incl. defaults and the `print`/return semantics.
- **Settings** — §2: six settings; bundled (not CDN) Font Awesome; empty-option failure mode.
- **Migration** — §1, §2: source schema, guest cookie semantics (30-day, `rand()`), option key `gd_mylist_settings`, deactivation data loss.
- **Deactivation** — §1: legacy drops the table; Pinnit retains by design.
- **Personal data** — §1, §4: guest rows are keyed by cookie value with no email, so WP exporter/eraser can only cover authenticated rows; guests need their own clearing path.
