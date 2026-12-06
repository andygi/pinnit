# Pinnit threat model — Phase 1

Scope: the data/API foundation (schema, identity, persistence, migration). REST endpoints, admin UI, and frontend arrive in later phases and must inherit these boundaries.

## Actors

| Actor | Capabilities | Trust level |
| --- | --- | --- |
| Authenticated owner | Reads and mutates own list | Semi-trusted; browser is untrusted |
| Guest owner | Reads and mutates a browser-bound list when guest lists are enabled | Untrusted; identity rests on a bearer cookie |
| Shared viewer | Read-only access to one list through a share ID | Untrusted |
| Administrator | Plugin settings, opt-in migration trigger, uninstall choice | Trusted, capability-checked (`manage_options`) |
| Anonymous attacker | Any request without credentials | Untrusted |
| Legacy plugin data | Source rows in `{prefix}gd_mylist` | Untrusted input during migration |

## Assets

1. Wishlist rows (ownership integrity and privacy).
2. Guest bearer token (cookie) — grants write access to one guest list.
3. Share ID — grants read access to one list.
4. Site options (`pinnit_settings`, schema version, migration record).
5. Legacy table contents during migration (must never be modified or destroyed).

## Trust boundaries

- Browser → WordPress HTTP (cookies, REST/shortcode params): untrusted.
- Client-supplied owner identity: **never trusted**. Owners are derived server-side.
- Legacy database rows: untrusted input to the migration reader.
- Admin-supplied settings: sanitized before storage.

## Threats and mitigations

| # | Threat | Mitigation (enforced where) |
| --- | --- | --- |
| T1 | Client supplies another user's ID to read/mutate their list (legacy flaw) | `Identity::owner_for_write()` derives owner from `get_current_user_id()` or validated guest cookie only; repository accepts an `Owner` object, never a raw posted ID |
| T2 | Guest token guessing/fixation | Token is 32 bytes from `random_bytes()` (unguessable), validated against a strict format before use; only the SHA-256 hash is stored, so a DB leak does not leak live tokens |
| T3 | Guest token leaks via XSS/JS | Cookie is `HttpOnly`, `Secure` on HTTPS, `SameSite=Lax`, scoped to `COOKIEPATH`/`COOKIE_DOMAIN` |
| T4 | Shared list mutated via share ID | Share ID resolution returns a read-capable owner only; no repository write method accepts a share-resolved owner |
| T5 | SQL injection in list operations | All queries go through `$wpdb->prepare()` with `%d`/`%s` placeholders; no string concatenation of user values (legacy `gd_dbQuery::isInMylist()` pattern is banned) |
| T6 | CSRF on mutations | Nonces are checked at the endpoint layer (Phase 2+); the data layer additionally requires a validated server-derived owner, which cross-site requests cannot forge for guests (SameSite) or users |
| T7 | Malformed legacy data corrupts the new table | Migration casts to integer, skips non-numeric item/owner values, skips unknown users, counts every skip, and records a resume point |
| T8 | Migration destroys or locks legacy data | The migration reader only runs `SELECT` against the source; failures never write to the legacy table; migration is idempotent per row (unique key + exists-check) so retries are safe |
| T9 | Deactivation data loss (legacy dropped its table) | Deactivation is a no-op for storage; deletion happens only in `uninstall.php` when the explicit `delete_on_uninstall` setting is true |
| T10 | Privilege escalation via settings | `Settings::sanitize()` whitelists keys and types; future admin screens check `manage_options` before save endpoints |
| T11 | Arbitrary post types injected into lists | Repository validates the target post exists and its type is in the allowed set at write time; list reads re-check post status |

## Non-goals / documented limits

- Single-site only in v1 (Phase 0 decision); no network-wide data model.
- Guest identity is a bearer cookie: anyone holding the cookie owns that list. This is acceptable for a wishlist; it must not be used as an account credential.
- Share IDs are bearer read tokens; revocation deletes the share row.

## Verification hooks

- `tests/php` covers ownership derivation, token validation, share read-only resolution, duplicate/malformed migration handling, deactivation retention, and uninstall behavior.
- Phase 2 must add endpoint-level tests proving nonce + capability + owner-derivation checks; Phase 3 must add browser tests for cookie flags and share access.
