# Phase 5B — Button customization: pin icon, editable labels, and shared button classes

Ordered after [Phase 5](05-ADMIN-AND-GUIDES.md) and before [Phase 6](06-RELEASE.md), which builds on the shipped feature set. This phase completes the button-appearance work started in [Phase 4C](04c-BUTTON-STYLE-CONVENTIONS.md) and [Phase 5](05-ADMIN-AND-GUIDES.md): icon choice, site-owner-editable labels with translation support, and one class-configuration path that covers every button Pinnit renders.

## Objective

Give site owners, without writing code:

- a choice between the heart and a pin icon for the pin/unpin button;
- editable button labels in the CMS (Add / Remove, and the login prompt), with Pinnit's standard translations as defaults so the strings stay multilingual;
- one CSS-class configuration that applies to every button Pinnit renders, not only the pin button.

## Prerequisites

Phases 0–5 are complete. `wp-element-button` ships on the pin button (Phase 4C decision) and `button_css_classes` exists for the pin button (Phase 5).

## Work

### 1. Pin icon option

- [ ] Vendor the provided pin (thumbtack) SVG (`thumbtack-solid-full.svg`, Font Awesome Free 7.3.1) into the plugin as an inline React component next to the existing heart icon (`src/frontend/button.jsx`). No icon font, no remote assets — same local inline-SVG pattern.
- [ ] Resolve the license before shipping: Font Awesome Free icons are CC BY 4.0, which requires attribution. Either (a) ship it with attribution recorded in `readme.txt` (and the source comment kept in the file) and record it in the Phase 0 rights/provenance review, or (b) redraw an equivalent original pin glyph to keep the asset set license-clean. The choice is presented to the user; the user-provided file defaults to (a).
- [ ] Add a `button_icon` setting (`heart` | `pin`, default `heart`), whitelisted and sanitized in `Settings`; extend the REST settings schema.
- [ ] Render the chosen icon on both paths: the React button, and the server-rendered fallback (the fallback currently renders text only — add the inline SVG there too, or document and test that the fallback stays text-only; pick one and make both paths consistent).
- [ ] Icon renders at the same size as the heart (18px), inherits `currentColor`, and is `aria-hidden` (the label carries the meaning).
- [ ] Update the icon's fill logic for the pinned/unpinned states equivalently to the heart.

### 2. Button labels in the CMS and multilingual support

- [ ] Add label settings (e.g. `label_add`, `label_remove`, `label_login_required`) with empty defaults. Empty means "use Pinnit's translated strings" — the defaults keep flowing through `__( ... , 'pinnit' )` so existing `.po/.mo` translations and string-translation plugins (Polylang, WPML string translation) keep working.
- [ ] Custom labels override the defaults on both render paths (React props from the mount, server fallback). Labels are plain text: escaped on output, never interpreted as HTML.
- [ ] Expose the label fields in the Settings screen under Button appearance, with help text explaining that empty fields use the site's current language.
- [ ] Make the custom labels available to string-translation plugins where feasible (register them with `register_setting`-visible option data); do not build a custom translation UI — v1 scope is "editable defaults", not per-language overrides.
- [ ] Decide the fallback scope: pin button labels only (Add/Remove/login), or also list buttons (Retry, Remove, Clear list, Previous, Next, Copy link, Disable sharing). Record the decision with rationale; the pin button is the minimum.

### 3. One class configuration for all Pinnit buttons

- [ ] Generalize the existing `button_css_classes` setting from Phase 5: the configured classes apply to every button Pinnit renders, not only the pin button. Inventory the buttons first: pin/unpin button (server fallback + React), list Retry, per-item Remove, Clear list, pagination Previous/Next, Copy link, Disable sharing, and the share-box buttons. Record the inventory with render paths (all list buttons are React-rendered today).
- [ ] Keep Pinnit's own structural classes intact on every button; the configured classes are added, never replace. Keep `wp-element-button` on the pin button as decided in Phase 4C; evaluate adding it to the other list buttons with the same evidence standard and record the decision.
- [ ] Apply classes identically on every render path; no server/React drift.
- [ ] Update the setting's label/help text in the admin to say it affects all Pinnit buttons, and update the docs (`docs/frontend.md`, `docs/user-guide.md` section 7).
- [ ] Decide whether a separate class field per button group is needed (e.g. pin vs. list buttons). Default: one shared field; split only if a concrete use case appears. Record the decision.

## Tests

- [ ] PHP: settings sanitization for `button_icon` and the label fields (unknown values fall back, empty labels stay empty, HTML in labels is stripped); fallback markup carries the chosen icon/labels/classes; REST schema roundtrips.
- [ ] JS: React button renders pin and heart icons and custom labels; list buttons carry the configured classes.
- [ ] Browser: icon switch appears on the frontend for both render paths; custom label end to end; classes present on a list button (e.g. Clear list).
- [ ] Existing suites stay green (build, lint:js, lint:js:wp, lint:php, PHPCS, test:php, test:js, test:e2e).

## Exit criteria

- [ ] Icon choice (heart/pin) works on both render paths, with the license decision recorded and attributed if Font Awesome is kept.
- [ ] Button labels are editable in the CMS; empty labels fall back to Pinnit's translations, and the strings remain translatable.
- [ ] The CSS class configuration applies to every button Pinnit renders, verified per button in the inventory.
- [ ] Docs describe icon, labels, and the shared class setting for theme developers and site owners.

## Gate

The icon-license decision (attribution vs. original artwork) and the label-scope decision (pin button only vs. all list buttons) are presented to the user with the evidence before Phase 6 begins.
