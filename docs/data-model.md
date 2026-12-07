# Pinnit data model and lifecycle decisions — Phase 1

These are the Phase 1 implementation decisions behind `includes/`. They implement the Phase 0 defaults recorded in `planning/00-DISCOVERY.md`.

## Storage model: custom tables

Decision: two custom tables created with `dbDelta()` under the site prefix, InnoDB via `dbDelta` defaults, WordPress charset/collation.

- `{prefix}pinnit_items` — one row per pinned item.
  - `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
  - `owner_type` VARCHAR(10) — `user` or `guest`
  - `owner_ref` VARCHAR(64) — user ID as a decimal string, or SHA-256 hex of the guest token
  - `item_id` BIGINT UNSIGNED — WordPress post ID
  - `created_at` DATETIME — set by PHP at insert time (UTC, `current_time('mysql', true)`)
  - UNIQUE `owner_item` (`owner_type`, `owner_ref`, `item_id`) — dedupe and migration idempotency
  - KEY `item_id` (`item_id`) — "who pinned this post" lookups
- `{prefix}pinnit_shares` — read-only share handles.
  - `share_id` CHAR(32) hex, PRIMARY KEY — bearer read token
  - `owner_type`, `owner_ref` — resolves to exactly one owner
  - `created_at` DATETIME
  - UNIQUE `owner` (`owner_type`, `owner_ref`) — one share per list

Why not options or post meta: lists are per-owner, high-frequency, require unique constraints and counted/paginated queries; a table is the documented access pattern (Phase 0 findings showed the legacy table approach but with missing constraints — fixed here).

Schema version is tracked in the `pinnit_schema_version` option. `Schema::install()` is idempotent (`dbDelta`), and `Schema::maybe_upgrade()` runs on every admin request so upgrades apply without reactivation.

## Identity model

- Logged-in owners: derived server-side from `get_current_user_id()`. Client-supplied IDs are never accepted (legacy flaw, T1).
- Guest owners: a 32-byte `random_bytes()` token, 43-char base64url, issued on `init` when guest lists are enabled and the user is logged out. Cookie `pinnit_guest_token`: 30 days, `HttpOnly`, `Secure` when HTTPS, `SameSite=Lax`, scoped to `COOKIEPATH`/`COOKIE_DOMAIN`. Only `hash('sha256', $token)` is stored (`owner_ref`), so the database never holds a live token (T2).
- Writes without a valid identity fail closed: a guest with no valid cookie gets an error and a fresh token on the next page load; nothing is written.
- Shared access: `pinnit_shares.share_id` resolves to an owner for reads only. No write path accepts a share-resolved owner (T4). Revocation = row deletion.

## Lifecycle

- **Activation:** `Schema::install()`, schema version recorded.
- **Every admin load:** `Schema::maybe_upgrade()` (repeatable, versioned migrations).
- **Deactivation:** no storage changes. Data is retained (T9).
- **Uninstall:** `uninstall.php` does nothing unless `pinnit_settings.delete_on_uninstall` is true; then it drops both tables and deletes `pinnit_settings`, `pinnit_schema_version`, and `pinnit_legacy_migration`. This is the deliberate permanent-cleanup path only.
- **Multisite:** single-site only in v1 (Phase 0 decision). Per-site tables under the current site prefix; no network uninstall fan-out is attempted.

## Legacy migration contract (GD Mylist → Pinnit)

- **User-initiated only.** Phase 1 exposes authenticated-user migration through WP-CLI (`wp pinnit migrate-legacy`). Guest rows are imported only through the browser-bound admin flow planned for Phase 2, where the matching legacy cookie and Pinnit guest token are available together. Nothing runs on activation.
- **Source validation first:** the service verifies the legacy table exists with the expected columns (`id`, `item_id`, `user_id`, `insert_date`); any mismatch aborts with a structured `WP_Error` before touching data.
- **Read-only against the source:** only `SELECT` statements are issued against `{prefix}gd_mylist`; the source is never modified, locked, or dropped, and failures preserve it.
- **Mapping rules:**
  - `user_id` that is a positive integer matching an existing WP user → imported as that user's Pinnit list.
  - Guest rows are imported only when the caller passes the legacy guest ID from the current browser's `gb_mylist_guest` cookie, and only those rows are re-keyed to the current browser's Pinnit guest identity. No bulk guest import (Phase 0 decision).
  - Non-numeric or missing `item_id`/`user_id` values are skipped and counted (malformed rows, T7).
  - Posts that no longer exist are skipped and counted.
- **Idempotent / retry-safe:** rows are processed in `id` order with a recorded `last_id` resume point; the destination unique key plus an exists-check make re-runs no-ops for already-imported rows. Re-running a completed migration is safe.
- **Completion record:** the `pinnit_legacy_migration` option stores status (`idle`/`running`/`complete`/`failed`), counters (imported, skipped duplicates, skipped malformed, skipped missing posts, skipped guests), `last_id`, timestamps, and the source table name used.
- **Batched:** default 100 rows per pass, configurable, so large tables do not build unbounded queries.
- **Settings mapping:** on the first (fresh) run, the migration reads the legacy `gd_mylist_settings` option and maps the one setting with a safe Pinnit equivalent: `is_anonymous_allowed` → `guest_lists_enabled`. Retries never re-apply it. The legacy automatic-button and Font Awesome/icon settings have no direct equivalent and are recorded as skipped in the migration status (`settings_mapped`); automatic insertion is implemented in Phase 4B with its own Pinnit setting.

## Personal data

- **Export (authenticated lists):** Pinnit registers a WordPress personal-data exporter (`wp_privacy_personal_data_exporters`, key `pinnit`). For an email that resolves to a user, it exports every pinned item (item ID, title, URL) in pages of 100. Guest rows carry no email and cannot be attributed through this API.
- **Erase (authenticated lists):** Pinnit registers an eraser (`wp_privacy_personal_data_erasers`, key `pinnit`). Erasure deletes every row for the resolved user and reports the removed count. Unknown emails are a reported no-op.
- **Guest erasure:** guests have no account, so their erasure path is the "Clear list" control on their own wishlist (REST `DELETE /pinnit/v1/items` with the browser's guest identity), which deletes exactly the browser-bound rows.
- **Guest retention/expiry rule:** the guest token cookie expires after 30 days. Rows are keyed by a hash of the token and are retained until the guest clears their list, the token's rows are cleared another way, or the site runs an explicit delete-on-uninstall. An expired cookie means the browser can no longer address the old rows (a fresh identity is issued); the orphaned rows stay in the table until uninstall cleanup — they are never re-attached to a new identity.
- **Deactivation:** no storage changes; data is retained. Permanent deletion happens only through the explicit `delete_on_uninstall` choice (see Lifecycle above).

## Trust-boundary rules baked into the data layer

- Every query is `$wpdb->prepare()`-ed; integers are `absint`-ed; owner refs are format-validated strings (T5).
- Repository write methods require an `Identity\Owner` derived server-side; there is no method accepting a raw owner string from a request.
- Item validation at write time: post exists, post type in the allowed set, `absint` ID (T11).
- Structured errors use `WP_Error` with `pinnit_*` codes; no raw DB errors surface to clients.
