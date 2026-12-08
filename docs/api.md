# Pinnit REST API — `pinnit/v1`

All routes live under the `pinnit/v1` namespace. Responses use WordPress REST
conventions: JSON bodies, `WP_Error`-shaped error envelopes
(`{ code, message, data: { status } }`), and `X-WP-Total` / `X-WP-TotalPages`
headers on list reads.

## Authorization model

- **Wishlist routes** (`/items*`): the owner is derived server-side by
  `Identity::owner_for_write()`. Logged-in requests use the current WordPress
  user; guest requests use the browser's `pinnit_guest_token` cookie (only its
  SHA-256 hash is ever stored). Request input never selects an owner. Guests
  without a valid token, or any write when guest lists are disabled, get
  `401` (`pinnit_guest_identity_required` / `pinnit_login_required`).
- **CSRF:** cookie-authenticated (logged-in) requests must present a valid
  `wp_rest` nonce (the `X-WP-Nonce` header used by `apiFetch`). This is
  WordPress core's cookie-authentication check; a missing nonce downgrades the
  request to anonymous (which then fails closed in the permission callbacks),
  and an invalid nonce is rejected with `rest_cookie_invalid_nonce`.
- **Settings routes** (`/settings`): require the `manage_options` capability
  enforced in the permission callback. Anonymous requests get `401`; logged-in
  users without the capability get `403` (`pinnit_rest_forbidden`).
- **Share-resolved owners are read-only.** No route accepts a share ID for
  writes; the repository rejects read-only owners with `pinnit_forbidden`.

## Routes

### `GET /pinnit/v1/items`

List the caller's own pinned items, newest first.

| Query param | Type    | Default | Notes                          |
| ----------- | ------- | ------- | ------------------------------ |
| `page`      | integer | 1       | Minimum 1.                     |
| `per_page`  | integer | 20      | Bounded to 100 (repository cap). |

Response `200`:

```json
{
  "items": [
    { "id": 42, "title": "Second Post", "url": "https://example.test/second-post/" },
    { "id": 17, "title": "First Post", "url": "https://example.test/first-post/" }
  ],
  "total": 2,
  "page": 1,
  "per_page": 20
}
```

`items` carries hydrated `{ id, title, url }` objects (one additional query,
shared with the server-rendered fallback). Posts that are deleted or no
longer published are omitted from `items` but remain in `total`, so
pagination stays consistent with storage. Out-of-range pages return an empty
`items` array with `200`.

### `POST /pinnit/v1/items`

Pin an item for the caller's own list.

| Body param | Type    | Required | Notes       |
| ---------- | ------- | -------- | ----------- |
| `item_id`  | integer | yes      | Minimum 1.  |

Responses:

- `200` `{ "status": "added", "item_id": 42 }`
- `200` `{ "status": "exists", "item_id": 42 }` — re-pinning is reported, not an error
- `400` `rest_invalid_param` / `pinnit_invalid_item` — malformed ID
- `404` `pinnit_item_not_found` — post no longer exists
- `422` `pinnit_item_not_allowed` — post type not in `allowed_post_types`

### `DELETE /pinnit/v1/items/{item_id}`

Remove a pin. **Idempotent**: removing a pin that is not on the list returns
the same shape with `status: "not_found"`, still `200`.

Responses:

- `200` `{ "status": "removed", "item_id": 42 }`
- `200` `{ "status": "not_found", "item_id": 42 }`

### `GET /pinnit/v1/settings`

Read all settings. Requires `manage_options`.

Response `200`: the full settings object (defaults applied):

```json
{
  "guest_lists_enabled": true,
  "sharing_enabled": true,
  "allowed_post_types": ["post", "page"],
  "auto_insert_button": false,
  "button_css_classes": "",
  "delete_on_uninstall": false
}
```

### `POST /pinnit/v1/settings`

Update settings. Requires `manage_options`. Omitted keys keep their current
value (merge semantics); provided keys must match the schema:

| Body param             | Type             | Notes                                  |
| ---------------------- | ---------------- | -------------------------------------- |
| `guest_lists_enabled`  | boolean          |                                        |
| `sharing_enabled`      | boolean          |                                        |
| `allowed_post_types`   | array of string  | Unknown post types are dropped server-side; an empty list resets to defaults. Core also accepts comma-separated scalar strings for array args. |
| `auto_insert_button`   | boolean          |                                        |
| `button_css_classes`   | string           | Space-separated extra CSS classes for the pin button; sanitized server-side (invalid tokens dropped, duplicates removed, Pinnit structural classes rejected). |
| `delete_on_uninstall`  | boolean          |                                        |

Response `200`: the sanitized settings as stored. A write that changes nothing
is a successful `200`.

Errors: `403` `pinnit_rest_forbidden` (missing capability), `400`
`rest_invalid_param` (schema violation, e.g. a string where a boolean is
required), `500` `pinnit_settings_save_failed` (persistence failure).

### `POST /pinnit/v1/share`

Create (or return) the caller's read-only share handle. Requires
`sharing_enabled` and a writable list identity (same permission model as
`/items`).

Response `200`:

```json
{
  "share_id": "e5f1c2…32 hex chars",
  "share_url": "https://example.test/?pinnit_share=e5f1c2…",
  "read_only": true
}
```

Creation is idempotent: a second call returns the existing handle. `share_url`
is the canonical home-page URL; the frontend share box links to the page the
visitor is on (any page rendering a `[pinnit_list]`) with the same
`pinnit_share` query argument.

Errors: `403` `pinnit_sharing_disabled` (sharing disabled),
`401` `pinnit_guest_identity_required` / `pinnit_login_required`.

### `DELETE /pinnit/v1/share`

Revoke the caller's own share handle. Only the owner can revoke, and the
route resolves the handle from the authenticated identity — a request can
never revoke someone else's share.

Response `200` `{ "status": "revoked" }` or `200`
`{ "status": "not_found" }` when no share handle exists.

Revocation takes effect immediately: the share URL stops resolving with
`404 pinnit_invalid_share`.

### `GET /pinnit/v1/share/{share_id}`

Read-only view of a shared list. **Bearer-token semantics:** knowing the
32-hex-character share ID grants read access; no nonce or authentication is
required, and no write is possible through this route. The ID is unguessable
(128 bits of CSPRNG output) and the route regex rejects malformed IDs with
`404`.

| Query param | Type    | Default | Notes                            |
| ----------- | ------- | ------- | -------------------------------- |
| `page`      | integer | 1       | Minimum 1.                       |
| `per_page`  | integer | 20      | Bounded to 100 (repository cap). |

Response `200`: same hydrated payload as `GET /items`, with the same
`X-WP-Total` / `X-WP-TotalPages` headers.

Errors: `403` `pinnit_sharing_disabled` (sharing disabled since the link was
created), `404` `pinnit_invalid_share` (unknown or revoked share ID).

## Not covered by this REST namespace

Personal-data export and erasure use WordPress privacy exporter/eraser hooks,
not REST endpoints. Phase 4 implements these hooks and guest-list clearing;
Phase 6 rechecks them as release criteria.
