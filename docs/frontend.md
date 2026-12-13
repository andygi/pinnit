# Pinnit frontend reference

## Integration surfaces

| Surface | Tag / name | Attributes | Notes |
| ------- | ---------- | ---------- | ----- |
| Shortcode | `[pinnit_button]` | `item_id` (defaults to the current post ID inside the loop) | Pin/unpin toggle for one item. |
| Shortcode | `[pinnit_list]` | `per_page` (default 20, capped at 100), `share_box` (`yes`/`no`), `show_count` (`yes`/`no`, default `no`) | The viewer's own wishlist. |
| Theme hook | `pinnit_button` (action) | `item_id` (post ID to pin/unpin) | `do_action( 'pinnit_button', $item_id )` echoes the same mount as `[pinnit_button]`; echoes nothing without a valid ID. |
| Theme hook | `pinnit_list` (action) | attribute array: `per_page`, `share_box`, `show_count` (all optional) | `do_action( 'pinnit_list', $atts )` echoes the same mount as `[pinnit_list]`. |
| Auto insertion | `auto_insert_button` setting | — | When on, the pin button is appended to single post content (posts only, never pages; the post type must be pinnable). Skipped when the content already contains a Pinnit mount. |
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

## Theme styling

The pin button carries the shared WordPress button class `wp-element-button` — the same class core's Button block emits — in addition to Pinnit's own classes, on both the server-rendered fallback and the React-rendered button. Block themes that style buttons through `theme.json` (`styles.elements.button`, selector `.wp-element-button, .wp-block-button__link`) therefore style the Pinnit button out of the box, with no theme changes needed. Pinnit's own stylesheet only sets structural properties (flex layout, gap, cursor), so a theme's colors, padding, and radius apply cleanly; where a theme defines no button styles, the button keeps its browser-default look with Pinnit's structural layout. For precise custom CSS, target `pinnit-button` and its state classes (`is-pinned`, `is-login-required`).

Site owners can add extra classes through the **Button CSS classes** setting (Settings → Pinnit → Button appearance). The value is a space-separated list of class names; each token must already be a valid CSS class name — tokens containing anything else (e.g. `onclick=…`, quotes, tags) are dropped on save, duplicates are removed, and Pinnit's own structural classes (`pinnit-button`, `wp-element-button`, the state classes) are always preserved and never overridable through the setting. The configured classes are applied to **every button Pinnit renders** — the pin/unpin button and all wishlist list buttons (remove, clear, retry, pagination, share controls) — identically on the server-rendered fallbacks and the React buttons; themes and page builders can therefore restyle all of them with their own classes (for example `btn btn-primary`).

## Icon and labels

- **Icon** (`button_icon` setting, Settings → Pinnit → Button appearance): `heart` (default), `pin`, or `none` (text-only button). `heart` and `pin` are inline SVGs rendered by the same component on the fallback and the React path; the pin path is Font Awesome Free 7.3.1 (thumbtack, solid), © Fonticons, Inc., CC BY 4.0 — attributed in `readme.txt`. The icon fills (`currentColor`) when the item is pinned. `none` renders no icon on either path — the fallback emits no `<svg>` and the React button renders the label only.
- **Labels** (`button_labels` setting): per-button custom text for every Pinnit button — `add`, `remove`, `login` on the pin button; `retry`, `remove_item`, `clear_list`, `previous`, `next` on the list; `copy_link`, `disable_sharing`, `create_share` in the share box. Empty values mean "use Pinnit's translated string", so `__()` translations and string-translation plugins keep working without duplication. Values are sanitized to plain text server-side; the REST schema accepts only the known keys. Labels ride along on the mount props (`labels`), so the React components and the server fallbacks always render the same text.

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
