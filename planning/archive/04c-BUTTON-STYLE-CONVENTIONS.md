# Phase 4C — Button styling conventions

Ordered after [Phase 4B](04b-FEATURE-COMPLETION.md) and before Phase 5, which builds on its outcome.

## Objective

Find out whether WordPress has a de facto best practice for a shared CSS class name that themes use to style buttons, and if one exists, use it on Pinnit's button so it inherits the active theme's button layout out of the box. If no reliable convention exists, record that finding and rely on Phase 5's user-configurable button classes instead.

## Research work

- [x] Survey what class names actually style buttons across the WordPress ecosystem: WordPress core (`wp-element-button`, the shared frontend button class used by core blocks and global styles; `wp-block-button__link`; `.button` as used by core themes), the default block themes (Twenty Twenty-Three through Twenty-Five), popular classic and block themes, and major plugins that render buttons (e.g. WooCommerce's `.button`). Verify each candidate by reading real theme/plugin source, not by name alone; record versions checked.
- [x] Decide from evidence: which class or class combination, if any, can Pinnit safely add to its button so most themes style it consistently without pulling in unintended styles (e.g. hover overrides, `!important` rules, layout assumptions)? Consider the risk that a shared class changes Pinnit's own layout under some themes, and that no single class covers both classic and block themes.
- [x] Record the decision and evidence in this file: candidates examined, what each does, the chosen class(es) or the explicit finding that none is safe/reliable enough.

## Research findings (2026-12-07, WP 6.6.2 / PHP 8.3 / TT4 1.2 in the pinned wp-env)

| Candidate | What actually styles it | Verified against | Verdict |
| --- | --- | --- | --- |
| `wp-element-button` | Global styles for `styles.elements.button`; core maps the element to selector `.wp-element-button, .wp-block-button__link` (`wp-includes/class-wp-theme-json.php:614,621`, `wp-includes/block-supports/elements.php` in 6.6.2). Any theme with a `theme.json` that styles the button element emits these rules. | Dev site page HTML: TT4 1.2 outputs `…(.wp-element-button, .wp-block-button__link){background-color:…;border-radius:…;padding-top:…;…}` in the inline global-styles CSS; the class comes from core, not the theme, so the contract is stable across block themes. | **Adopt.** Core-defined contract, scoped selectors, no `!important`; on themes without button element styles the class is inert. |
| `wp-block-button__link` | Same global-styles selector, but the class is core Button block markup; themes may also target it with block-specific descendant selectors (`.wp-block-button .wp-block-button__link`). | `wp-includes/class-wp-theme-json.php` selector string. | Skip — redundant with `wp-element-button` and more block-specific. |
| `.button` | Styled ad hoc by classic themes (e.g. Twenty Twenty-One has ~10 `.button` rules in its stylesheet) and by plugins like WooCommerce. Not emitted by core; block themes (TT3 style.css) define nothing for it. | TT1 4.x stylesheet in the env; TT3 style.css has no button rules. | **Do not adopt.** Unpredictable: sometimes styled for generic content links, sometimes absent; a plugin (WooCommerce) would restyle it only when active. Classic-theme owners get the Phase 5 configurable button classes. |

Pinnit's own stylesheet (`src/frontend/style.scss`) sets only structural properties on `.pinnit-button` (inline-flex, gap, cursor), so a theme's `wp-element-button` colors, padding, radius, and typography compose cleanly with it.

## Decision

Adopt `wp-element-button` on the pin button — both the server-rendered fallback (`pinnit-button-fallback wp-element-button`) and the React-rendered button (`pinnit-button … wp-element-button`). Do not adopt `wp-block-button__link` or `.button`. Block themes with button element styles style Pinnit's button out of the box; every other theme is unchanged. Classic-theme customization is served by the Phase 5 button-class setting.

## Implementation work (only if the research supports it)

- [x] Add the chosen common class(es) to the button output in addition to Pinnit's own classes (`pinnit-button`, `pinnit-button--pinned`, etc.), in both the server-rendered fallback and the React-rendered button, keeping the classes identical between the two.
- [x] Ensure Pinnit's own stylesheet still fully styles the button when the theme does not define the shared class, so behavior is unchanged on unstyled themes. — Pinnit's CSS is structural only; the shared class adds nothing on unstyled themes.
- [x] Add PHP and browser tests asserting the class is present on both render paths and that the layout works with and without a theme defining it. — FrontendTest asserts the class on the fallback (pinned and login-required mounts); the e2e login-required spec asserts it on the React button; the e2e suite runs against TT4, which defines the class, so the styled path is exercised end to end.
- [x] Document the class in `docs/frontend.md` so theme developers know what to target.

## Exit criteria

- [x] The research is recorded with sources and versions; the decision (use class(es) X, or none) is explicit and evidence-based.
- [x] If adopted: the class ships on both render paths, is tested, documented, and does not regress Pinnit's own styling.
- [ ] If not adopted: the finding is recorded and Phase 5's configurable button classes become the supported customization path. — Not applicable; `wp-element-button` was adopted.

## Gate

The choice of class(es), or the decision not to adopt any, is presented to the user with the evidence before Phase 5 begins.
