# Phase 4C — Button styling conventions

Ordered after [Phase 4B](04b-FEATURE-COMPLETION.md) and before Phase 5, which builds on its outcome.

## Objective

Find out whether WordPress has a de facto best practice for a shared CSS class name that themes use to style buttons, and if one exists, use it on Pinnit's button so it inherits the active theme's button layout out of the box. If no reliable convention exists, record that finding and rely on Phase 5's user-configurable button classes instead.

## Research work

- [ ] Survey what class names actually style buttons across the WordPress ecosystem: WordPress core (`wp-element-button`, the shared frontend button class used by core blocks and global styles; `wp-block-button__link`; `.button` as used by core themes), the default block themes (Twenty Twenty-Three through Twenty-Five), popular classic and block themes, and major plugins that render buttons (e.g. WooCommerce's `.button`). Verify each candidate by reading real theme/plugin source, not by name alone; record versions checked.
- [ ] Decide from evidence: which class or class combination, if any, can Pinnit safely add to its button so most themes style it consistently without pulling in unintended styles (e.g. hover overrides, `!important` rules, layout assumptions)? Consider the risk that a shared class changes Pinnit's own layout under some themes, and that no single class covers both classic and block themes.
- [ ] Record the decision and evidence in this file: candidates examined, what each does, the chosen class(es) or the explicit finding that none is safe/reliable enough.

## Implementation work (only if the research supports it)

- [ ] Add the chosen common class(es) to the button output in addition to Pinnit's own classes (`pinnit-button`, `pinnit-button--pinned`, etc.), in both the server-rendered fallback and the React-rendered button, keeping the classes identical between the two.
- [ ] Ensure Pinnit's own stylesheet still fully styles the button when the theme does not define the shared class, so behavior is unchanged on unstyled themes.
- [ ] Add PHP and browser tests asserting the class is present on both render paths and that the layout works with and without a theme defining it.
- [ ] Document the class in `docs/frontend.md` so theme developers know what to target.

## Exit criteria

- [ ] The research is recorded with sources and versions; the decision (use class(es) X, or none) is explicit and evidence-based.
- [ ] If adopted: the class ships on both render paths, is tested, documented, and does not regress Pinnit's own styling.
- [ ] If not adopted: the finding is recorded and Phase 5's configurable button classes become the supported customization path.

## Gate

The choice of class(es), or the decision not to adopt any, is presented to the user with the evidence before Phase 5 begins.
