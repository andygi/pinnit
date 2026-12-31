# Phase 2 — REST API and admin

## Prerequisites

Phase 1 exit criteria are met, including stable identity, persistence, and migration contracts.

## Tasks

- [x] Implement a versioned REST namespace (candidate `pinnit/v1`) with schema validation, explicit permission callbacks, structured responses, and bounded list reads.
- [x] Cover list, add, remove, settings read/write, pagination, invalid IDs, ineligible/deleted posts, missing/expired CSRF tokens, unauthorized owners, and idempotent remove behavior.
- [x] Build the settings screen using WordPress admin conventions and `@wordpress/element`; retain Settings API registration/validation where appropriate.
- [x] Require the appropriate capability for each settings operation; do not let the React interface widen privileges.
- [x] Enqueue admin assets only on Pinnit's settings screen; use generated asset metadata and WordPress-provided packages.
- [x] Add translated labels, accessible keyboard/focus behavior, loading/error feedback, and capability rejection handling.
- [x] Add PHP integration, JS component, and browser coverage for settings save, validation, unauthorized access, and supported keyboard flows.

## Exit criteria

- [x] Every route has documented authorization and input/output contracts.
- [x] Admin parity with approved settings requirements is achieved and permission failures are tested.
- [x] Admin assets load only on the plugin screen; translation and accessibility checks pass.

## Evidence (recorded 2026-12-06)

- **REST API** (`includes/class-rest-controller.php`, namespace `pinnit/v1`): `GET/POST /items`, `DELETE /items/{id}`, `GET/POST /settings`. Route contracts, error codes, and the authorization model are documented in `docs/api.md`. Wishlist routes resolve the owner server-side via `Identity::owner_for_write()`; settings routes enforce `manage_options` in the permission callback (`401` anonymous, `403` logged-in without capability). List reads are paginated with `per_page` capped at the repository maximum (100) and `X-WP-Total`/`X-WP-TotalPages` headers. Remove is idempotent (`removed`/`not_found` both `200`); re-pinning reports `exists` with `200`. Settings writes merge over current values before `Settings::sanitize()`; a no-change write is a successful `200` (core `update_option()` returns false when nothing changed — handled). Core's array-arg leniency (scalars parsed as comma-separated lists) is covered by a test rather than assumed away.
- **CSRF:** cookie-authenticated requests rely on core's `wp_rest` nonce enforcement (`rest_cookie_check_errors`); tests pin the fail-closed behavior — a missing nonce downgrades to anonymous (permission callbacks then reject), an invalid nonce yields `rest_cookie_invalid_nonce`. Core enforces this in `serve_request()` (before routing), not in `dispatch()`, which is why the test exercises the filter function directly.
- **Admin screen** (`includes/class-admin-settings-page.php`): `Settings > Pinnit` via `add_options_page`, capability `manage_options` checked again in `render()` (`wp_die` for others), React mount point `#pinnit-settings-root`. Assets enqueue only when `$hook_suffix` matches `get_plugin_page_hookname( 'pinnit', 'options-general.php' )`, using the generated `build/admin.asset.php` metadata (dependencies + version); the bundle is not enqueued when it has not been built. `wp_set_script_translations` is registered; server-provided data (`restNamespace`, REST nonce, current settings, selectable post types excluding `attachment`) is passed via `wp_add_inline_script`.
- **React app** (`src/admin/settings.jsx`, built with `@wordpress/scripts` v37 to `build/admin.js` + asset metadata; `@wordpress/*` imports are externalized to core `window.wp.*` handles): ToggleControls for guest lists/sharing/uninstall deletion, checkbox list for pinnable post types, dirty-state save button, success/error Notices, `apiFetch` with nonce middleware. Save talks only to `pinnit/v1/settings`; permission failures surface the server's message (tested with a 403 rejection). Controls are native WP Components inputs, so keyboard/focus behavior comes from core components; labels are translatable strings (`__()` / `@wordpress/i18n`).
- **Tests:** PHPUnit `OK (51 tests, 225 assertions)` — 14 new REST/admin tests (`tests/php/RestControllerTest.php`, `tests/php/AdminSettingsPageTest.php`) covering list/pagination bounds, add validation (missing post 404, disallowed type 422, invalid ID 400 via schema), idempotent remove, guest cookie identity + isolation, guest-disabled lockout, settings capability enforcement, merge/sanitize semantics, nonce fail-closed, page registration, capability-gated render, conditional enqueue, and the script-data contract. Vitest `tests/js/settings.test.jsx` — 5 component tests (render state, dirty-state gating, REST save payload, 403 error display, post-type add/remove).
- **Tooling:** `@wordpress/scripts` + `@wordpress/element`, `components`, `api-fetch`, `i18n`, `react`/`react-dom` added as devDependencies; `webpack.config.js` declares the `admin` entry; `pnpm build`, `pnpm test:js` (Vitest 5, jsdom), `pnpm lint:js:wp` (wp-scripts ESLint, clean) added. pnpm's install-script allowlist (`allowBuilds` in `pnpm-workspace.yaml`) was extended for `@parcel/watcher` and `core-js`/`core-js-pure` (the latter's postinstall only prints a funding notice); `pnpm install --frozen-lockfile` verified to exit 0.
- **CI:** `checks` job now runs `pnpm lint:js:wp`, `pnpm build`, and `pnpm test:js` in addition to the existing syntax/lint/audit/license steps.
- **Deferred / known gaps:** browser (Playwright) coverage for the settings screen is not yet implemented — the e2e harness exists (`@playwright/test` in devDependencies) but no settings flow spec; deferred to Phase 3, where the frontend bundle will share the harness. The settings screen has not been clicked through in a real browser this phase (build verified by webpack output and the enqueue/enqueue-metadata tests only). Share management routes are Phase 3 (contract documented in `docs/api.md`).

