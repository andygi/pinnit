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

- [x] Vendor the provided pin (thumbtack) SVG (`thumbtack-solid-full.svg`, Font Awesome Free 7.3.1) into the plugin as an inline React component next to the existing heart icon (`src/frontend/button.jsx`, `PinIcon`; the same static path is emitted by `Frontend::icon_svg()` for the server fallback). No icon font, no remote assets — same local inline-SVG pattern.
- [x] Resolve the license before shipping: Font Awesome Free icons are CC BY 4.0, which requires attribution. Either (a) ship it with attribution recorded in `readme.txt` (and the source comment kept in the file) and record it in the Phase 0 rights/provenance review, or (b) redraw an equivalent original pin glyph to keep the asset set license-clean. The choice is presented to the user; the user-provided file defaults to (a). — **User decision: option (a)**, attribution kept. Recorded in `readme.txt` (new Credits section) and in the source comments of `button.jsx` and `class-frontend.php`.
- [x] Add a `button_icon` setting (`heart` | `pin`, default `heart`), whitelisted and sanitized in `Settings` (`sanitize_icon()`); REST settings schema extended with the `heart`/`pin` enum.
- [x] Render the chosen icon on both paths: the React button, and the server-rendered fallback (the fallback currently renders text only — add the inline SVG there too, or document and test that the fallback stays text-only; pick one and make both paths consistent). — The fallback now renders the same inline SVG (`Frontend::icon_svg()`), so both paths are consistent.
- [x] Icon renders at the same size as the heart (18px), inherits `currentColor`, and is `aria-hidden` (the label carries the meaning).
- [x] Update the icon's fill logic for the pinned/unpinned states equivalently to the heart. — Same `filled` prop: `fill="currentColor"` when pinned, `none` otherwise, `stroke-width` 24.

### 2. Button labels in the CMS and multilingual support

- [x] Add label settings (e.g. `label_add`, `label_remove`, `label_login_required`) with empty defaults. Empty means "use Pinnit's translated strings" — the defaults keep flowing through `__( ... , 'pinnit' )` so existing `.po/.mo` translations and string-translation plugins (Polylang, WPML string translation) keep working. — Implemented as one `button_labels` map (`Settings::button_label_defaults()`: `add`, `remove`, `login`, `retry`, `remove_item`, `clear_list`, `previous`, `next`, `copy_link`, `disable_sharing`, `create_share`), all defaulting to `''`.
- [x] Custom labels override the defaults on both render paths (React props from the mount, server fallback). Labels are plain text: escaped on output, never interpreted as HTML. — Labels ride on the mount props (`labels`); the fallbacks use `Frontend::button_label()` and `esc_html()`.
- [x] Expose the label fields in the Settings screen under Button appearance, with help text explaining that empty fields use the site's current language. — 11 `TextControl`s whose placeholders are the translated defaults.
- [x] Make the custom labels available to string-translation plugins where feasible (register them with `register_setting`-visible option data); do not build a custom translation UI — v1 scope is "editable defaults", not per-language overrides. — The labels live in the one `pinnit_settings` option, readable and translatable by string-translation plugins; no custom UI.
- [x] Decide the fallback scope: pin button labels only (Add/Remove/login), or also list buttons (Retry, Remove, Clear list, Previous, Next, Copy link, Disable sharing). Record the decision with rationale; the pin button is the minimum. — **User decision: all buttons.** Every user-visible button Pinnit renders is covered by the 11 keys above; empty values keep the translations.

### 3. One class configuration for all Pinnit buttons

- [x] Generalize the existing `button_css_classes` setting from Phase 5: the configured classes apply to every button Pinnit renders, not only the pin button. Inventory the buttons first: pin/unpin button (server fallback + React), list Retry, per-item Remove, Clear list, pagination Previous/Next, Copy link, Disable sharing, and the share-box buttons. Record the inventory with render paths (all list buttons are React-rendered today). — Inventory: pin/unpin button (fallback + React, plus the login-required variant), list Retry (`pinnit-list__retry`), per-item Remove (`pinnit-list__remove`), Clear list (`pinnit-list__clear`), Previous/Next (`pinnit-list__page-prev`/`-next`), Copy link (`pinnit-share__copy`), Disable sharing (`pinnit-share__revoke`), Create share link (`pinnit-share__create`) — all via the `buttonClass()` helper in `list.jsx`, which merges the structural class with the configured ones.
- [x] Keep Pinnit's own structural classes intact on every button; the configured classes are added, never replace. Keep `wp-element-button` on the pin button as decided in Phase 4C; evaluate adding it to the other list buttons with the same evidence standard and record the decision. — **Decision: not added to list buttons.** Per the 4C evidence, `wp-element-button` is styled by block-theme global styles as a full-size primary CTA (padding, radius, typography sized for content buttons). Applying it to small inline list controls (Remove, pagination, share actions) would blow up their layout under block themes for no benefit; list buttons keep only their structural class plus the site-owner's configured classes.
- [x] Apply classes identically on every render path; no server/React drift. — The pin button's fallback and React output share the same class string; list buttons are React-only (recorded in the inventory) and all go through one helper.
- [x] Update the setting's label/help text in the admin to say it affects all Pinnit buttons, and update the docs (`docs/frontend.md`, `docs/user-guide.md` section 7).
- [x] Decide whether a separate class field per button group is needed (e.g. pin vs. list buttons). Default: one shared field; split only if a concrete use case appears. Record the decision. — **Decision: one shared field.** A theme styles all its buttons the same way; no concrete use case for a split appeared. Revisit on user request.

## Tests

- [x] PHP: settings sanitization for `button_icon` and the label fields (unknown values fall back, empty labels stay empty, HTML in labels is stripped); fallback markup carries the chosen icon/labels/classes; REST schema roundtrips. — `SettingsTest` (+4 tests: icon whitelist, label defaults, label sanitize/markup strip, non-array fallback), `FrontendTest` (+3 tests: icon in fallback and props, custom labels in all three fallbacks and props, list mount carries classes and labels), `RestControllerTest` (+1 test: icon/label roundtrip, invalid enum and unknown label key rejected with 400).
- [x] JS: React button renders pin and heart icons and custom labels; list buttons carry the configured classes. — `button.test.jsx` (+4: heart/pin viewBox, custom labels with translation fallback, custom login label), `list.test.jsx` (+3: shared classes on remove/clear with structural classes kept, custom labels with defaults, custom pagination labels), `settings.test.jsx` (+3: icon+labels saved over REST, translated placeholders, saved icon preselected).
- [x] Browser: icon switch appears on the frontend for both render paths; custom label end to end; classes present on a list button (e.g. Clear list). — New `tests/e2e/button-appearance.spec.js` (2 specs): admin switches to pin + custom labels and both the React button and the no-JS fallback show them, and the custom "Clear list" label reaches the list; shared classes verified on `.pinnit-list__clear` and the pin button.
- [x] Existing suites stay green (build, lint:js, lint:js:wp, lint:php, PHPCS, test:php, test:js, test:e2e). — Evidence below.

## Verification evidence (2026-12-08)

- `pnpm build` — compiled successfully.
- `pnpm lint:js` / `pnpm lint:js:wp` — clean.
- `pnpm test:js` — 42 tests passed.
- `pnpm test:php` — 109 tests, 441 assertions, OK (WP 6.6.2 / PHP 8.3 / MariaDB 10.11 in wp-env).
- `pnpm lint:php` — no syntax errors.
- PHPCS (`composer lint` via `composer:2` image) — main ruleset clean; the tests ruleset reports only the gitignored `tests/e2e/tmp/seed.php` runtime artifact (never committed).
- `pnpm test:e2e` — 12 tests passed (10 prior + 2 new button-appearance specs).

## Exit criteria

- [x] Icon choice (heart/pin) works on both render paths, with the license decision recorded and attributed if Font Awesome is kept. — Attribution path (a), approved by the user.
- [x] Button labels are editable in the CMS; empty labels fall back to Pinnit's translations, and the strings remain translatable.
- [x] The CSS class configuration applies to every button Pinnit renders, verified per button in the inventory.
- [x] Docs describe icon, labels, and the shared class setting for theme developers and site owners. — `docs/frontend.md` (Theme styling + new Icon and labels section), `docs/user-guide.md` section 7, `readme.txt` description + Credits.

## Gate

The icon-license decision (attribution vs. original artwork) and the label-scope decision (pin button only vs. all list buttons) are presented to the user with the evidence before Phase 6 begins. — Both decisions were approved by the user during this phase: (a) keep the Font Awesome thumbtack with CC BY 4.0 attribution, and (b) editable labels for all 11 buttons. Recorded above.

## Post-phase maintenance (2026-12-08, user-requested)

- Stylesheets moved to SASS: `src/frontend/style.css` replaced by `src/frontend/style.scss` (nesting plus `pinnit-inline-button` and `pinnit-item-row` mixins; compiled specificity stays flat, so all documented single-class selectors are unchanged). `sass` added as a devDependency; wp-scripts wires it into the existing build. No behavior or class-contract change.
- Button-class coverage audit completed against the full button inventory in item 3. Two gaps found and fixed: `.pinnit-share__create` (Create share link) had no inline-button styling and now shares the copy/revoke group; `.pinnit-button-fallback` (no-JS server fallback) now shares the base rule with `.pinnit-button` so both render paths are visually identical, and `.pinnit-list-fallback` uses the item-row mixin to match the React list. This closes the "identically on every render path" claim for the no-JS path.
- Evidence: `pnpm build`, `pnpm lint:js`, `pnpm test:js` (42), `pnpm test:php` (109/441), `pnpm license:inventory`, `pnpm test:e2e` (12) all green; no-JS fallback page visually verified. Committed as `d7bb6bb`.

## Post-phase maintenance (2026-12-13, user-requested)

- Added a third `button_icon` choice, `none` ("No icon" in the admin select), for a text-only pin/unpin button. `Settings::sanitize_icon()` whitelists `none`, the REST settings enum is now `heart`/`pin`/`none`, and both render paths honor it: `Frontend::icon_svg()` returns empty markup for the server fallback and the React button renders the label without an `<svg>` (`button.jsx`). Unknown values still fall back to `heart`.
- Tests extended: `SettingsTest` (icon whitelist accepts `none`), `FrontendTest` (fallback emits no icon markup and the mount prop carries `none`), `RestControllerTest` (`none` roundtrips over REST), `button.test.jsx` (no `<svg>` and label-only button with `icon="none"`), `settings.test.jsx` (the select offers the `none` option).
- Docs updated: `docs/frontend.md` (Icon and labels), `docs/user-guide.md` section 7, `readme.txt` description.
- Evidence: `pnpm build` compiled successfully; `pnpm lint:js` / `pnpm lint:js:wp` clean; `pnpm test:js` 44 tests passed; `pnpm test:php` 109 tests / 447 assertions OK (WP 6.6.2 / PHP 8.3 / MariaDB 10.11 in wp-env); `pnpm lint:php` no syntax errors; PHPCS main ruleset clean (tests ruleset reports only the gitignored `tests/e2e/tmp/seed.php` runtime artifact); `pnpm test:e2e` 12 tests passed.

## Post-phase maintenance (2026-12-13, user-requested): labels accordion

- The 11 custom label fields moved into a collapsed sub-accordion ("Custom button labels (optional)") inside the "Button appearance" panel in the admin, reducing the section's visual length. Fields are unmounted while collapsed, so the settings tests and the button-appearance e2e spec now open the accordion before touching label fields; the keyboard-operability spec is unaffected (it tab-tests the CSS-classes field, which stays outside the accordion).
- Evidence: `pnpm build` compiled successfully; `pnpm lint:js` / `pnpm lint:js:wp` clean; `pnpm test:js` 44 passed; `pnpm test:e2e` 12 passed.

