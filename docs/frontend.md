# Pinnit frontend reference

## Integration surfaces

| Surface | Tag / name | Attributes | Notes |
| ------- | ---------- | ---------- | ----- |
| Shortcode | `[pinnit_button]` | `item_id` (defaults to the current post ID inside the loop) | Pin/unpin toggle for one item. |
| Shortcode | `[pinnit_list]` | `per_page` (default 20, capped at 100), `share_box` (`yes`/`no`) | The viewer's own wishlist. |
| Legacy alias | `[show_gd_mylist_btn]` | `item_id` | Same rendering as `[pinnit_button]` (Phase 0 compatibility policy). |
| Legacy alias | `[show_gd_mylist_list]` | `share_list` (maps to `share_box`), `show_count` (accepted, ignored) | Same rendering as `[pinnit_list]`. |
| Block | `pinnit/list` | `perPage` (1–100), `shareBox` (bool) | Dynamic block; editor preview is a server render of the same markup. |

## Mount-point architecture

Every integration renders a server-side mount point:

```html
<div class="pinnit-root" data-pinnit="{JSON props}">fallback HTML</div>
```

- The fallback is fully functional without JavaScript: the list renders the
  first page as a plain `<ul>` with item titles and links, plus a count of
  items on later pages; the button renders its current `aria-pressed` state.
- When the React bundle is present it replaces the fallback with the
  interactive component (add/remove, pagination, share box, error + retry).
- Props carry only non-sensitive data: component name, item ID(s), page
  size, the resolved initial state, the REST namespace, and (for logged-in
  users only) a short-lived `wp_rest` nonce. No tokens, hashes, or share IDs
  beyond what the view already exposes.

## Conditional assets

The frontend bundle (`build/frontend.js` + `build/style-frontend.css`,
~8 KB minified combined) is registered on `init` and enqueued **only** when
at least one mount actually rendered on the page. The block editor script
(`build/block.js`) loads only with the block editor. No remote template
fetches, no icon fonts, no jQuery: the icon is an inline SVG.

## Sharing

- The share box appears only when the `share_box` attribute (or block
  attribute) is set **and** the `sharing_enabled` setting is on.
- Creating a share link mints (or returns) an unguessable read token; the
  share URL is the current page URL with `?pinnit_share={share_id}`.
- A visitor opening that URL sees the same page with the list in read-only
  mode: a notice, item links, pagination — no remove buttons, no share box.
- Revoking (`Disable sharing`) invalidates the token immediately; old links
  then show "This wishlist link is not valid."

## Accessibility and i18n

- The button is a real `<button>` with `aria-pressed` and `aria-busy` state.
- List mutations, pagination position, and share state are announced through
  polite live regions; errors use `role="alert"` and offer a Retry control.
- All strings use the `pinnit` text domain; the script registers translations
  via `wp_set_script_translations` (Jed/i18n JSON in `languages/`).
