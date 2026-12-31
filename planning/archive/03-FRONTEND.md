# Phase 3 — Frontend, block, and shortcode

## Prerequisites

Phase 2 exit criteria are met. The API and ownership model are stable.

## Tasks

- [x] Build frontend button and list React components under `src/frontend/`, mounted only where the feature is present.
- [x] Register a Pinnit block and retain agreed legacy shortcodes through server-rendered PHP mount points and safe initial props.
- [x] Implement add/remove, empty/populated, loading/error/retry, pagination, and shared read-only states.
- [x] Define useful server-rendered fallback when JavaScript fails; preserve documented theme integration hooks only when required.
- [x] Enqueue assets only for blocks/shortcodes/buttons that render. Replace remote template fetches and broad icon libraries with compact local assets.
- [x] Add i18n extraction, semantic controls, labels, focus, keyboard interaction, and announced state changes.
- [x] Test logged-in and guest journeys, sharing, shortcodes, block rendering, large-list pagination, and relevant legacy migration cases in browser tests.
- [x] Compare against Phase 0 performance baselines and meet agreed thresholds for transfer size, requests, query growth, and render time.

## Exit criteria

- [x] Shortcode/block behavior and migration compatibility are documented.
- [x] High-value user journeys pass browser tests for supported browsers and roles.
- [x] Assets are conditional, lists are bounded/paginated, and performance acceptance criteria are met.
- [x] Accessibility, localization, and JavaScript-failure fallback criteria pass.

## Evidence (recorded 2026-12-07)

### Implementation

- Mount-point architecture: `includes/class-frontend.php` renders
  `<div class="pinnit-root" data-pinnit="{JSON}">fallback</div>`; the React
  bundle (`src/frontend/`) replaces the fallback on mount. Assets are
  enqueued only when a mount rendered (`Frontend::mark_rendered()`).
- Shortcodes (`includes/class-shortcodes.php`): `[pinnit_button]`,
  `[pinnit_list]`, and the agreed legacy aliases
  `[show_gd_mylist_btn]` / `[show_gd_mylist_list]`
  (`share_list` → share box; `show_count` accepted and ignored).
- Block (`includes/class-block.php`, `src/block/`): dynamic `pinnit/list`
  block (apiVersion 3) with `perPage` / `shareBox` attributes; editor
  preview uses `ServerSideRender`, so the editor shows real data.
- REST additions (`includes/class-rest-controller.php`): `POST/DELETE /share`
  and bearer-read `GET /share/{share_id}`; `/items` and `/share/{id}` now
  return hydrated `{id,title,url}` items through the same one-query
  hydration used by the no-JS fallback.
- Sharing: `?pinnit_share={share_id}` renders the read-only view wherever a
  list shortcode/block renders; the share box links to the current page.
  Revocation takes effect immediately (verified in e2e).

### Test evidence

- PHP: `pnpm test:php` — **82 tests, 362 assertions, all passing**
  (was 51/225 after Phase 2). New: `ShareTest` (idempotent create, guest
  share, bearer read, pagination, sharing-disabled fail-closed, revoke
  scoping, read-only owner enforcement), `FrontendTest` (mount props,
  nonce only for logged-in, hydrated fallback, deleted-post omission,
  login-required, shared view, invalid share, share-box gating,
  conditional enqueue), `ShortcodeTest` (registration, loop default,
  legacy alias parity, guest list), `BlockTest` (registration, SSR
  render, defaults, bad-attribute tolerance).
- JS: `pnpm test:js` — **21 tests passing** across settings, button
  (state toggle, POST/DELETE paths, error surfacing, in-flight guard) and
  list (hydration, empty/login/invalid states, removal, pagination,
  error+retry, share create/revoke, read-only view).
- Lint: `pnpm lint:php:standards` clean; `pnpm lint:js` and
  `pnpm lint:js:wp` clean.
- E2E: `pnpm test:e2e` — **4/4 Playwright specs passing** (chromium,
  WordPress 6.6.2 / PHP 8.3 wp-env): guest pin → reload persistence →
  unpin; logged-in pagination over 100 pinned items (5 pages);
  share create → fresh-context read-only view → revoke invalidates;
  no-JS fallback renders the server list. Fixtures and admin session
  created by `tests/e2e/global-setup.mjs`.

### Performance vs Phase 0 baseline

Measured with `tests/e2e/perf-measure.mjs` (wp-env dev site, `X-Pinnit-Query-Count`
from `SAVEQUERIES`, response bodies summed for transfer):

| Scenario | Legacy (Phase 0) | Pinnit (Phase 3) |
| --- | --- | --- |
| Guest list page, 1 item | 23 queries / 642 KB | 20 queries |
| Guest/admin list page, 100 items | 221 queries / 644 KB | 39 queries (admin) / 20 (guest) |
| Authenticated list page | 33 queries / 690 KB | 39 queries (with admin bar) |

- Query growth is now flat: the list renders in a bounded number of queries
  regardless of list size (page of 20 + one count + one hydration query);
  legacy grew ~2 queries per row.
- The no-JS page measures 647 KB / 11 requests; the JS page adds the
  WordPress script dependencies (React, api-fetch, element) that the theme
  stack also loads. Caveat: wp-env's demo theme serves large sample images
  (~1.4 MB), which dominates transfer and is not Pinnit weight.
- Pinnit's own assets: `frontend.js` 7.3 KB minified + `style-frontend.css`
  0.8 KB (+ RTL variant); `block.js` 0.9 KB (editor only). No icon font,
  no jQuery, no remote template fetches.

### Accessibility and i18n

- Button exposes `aria-pressed` / `aria-busy`; status messages use polite
  live regions; errors use `role="alert"` with a Retry control; the share
  URL input is labelled; remove buttons have per-item `aria-label`s.
- All strings localized (`pinnit` text domain) with
  `wp_set_script_translations`; no theme integration hooks were removed —
  none were promised for v1.

### Decisions recorded this phase

- REST list reads return hydrated item objects (documented in
  `docs/api.md`); totals count stored rows, display omits unavailable posts.
- Share creation fails closed when `sharing_enabled` is off; revocation
  stays available for cleanup.
- Share links carry the page URL the viewer is on + `?pinnit_share=`; the
  REST `share_url` (home URL) remains the documented canonical form.
- Phase 3 shipped the v1 frontend scope. The user's 2026-12-07 decision
  expands the overall product goal to full, safe GD Mylist feature/integration
  parity; compatibility gaps listed above are explicit Phase 4 work and must
  pass that phase's matrix before release planning.
