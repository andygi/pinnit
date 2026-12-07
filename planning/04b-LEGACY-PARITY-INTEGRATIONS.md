# Phase 4B — GD Mylist feature parity: legacy integration surfaces

Part B of the split [Phase 4](04-LEGACY-PARITY.md). It closes the compatibility-integration matrix rows that existing GD Mylist site owners depend on: automatic insertion, theme hooks, AJAX consumers, markup/script extension points, and legacy share entry points. It also carries the cross-part acceptance, performance, and documentation work. [Part A](04a-LEGACY-PARITY-CORE.md) must be complete first.

## Prerequisites

Part A is complete: the legacy audit inventory is published and the core matrix rows (list lifecycle, content types, shortcodes, settings, migration, deactivation, personal-data export/erase) are closed with passing acceptance tests or user-approved replacements.

## Objective (Part B scope)

Provide safe, tested equivalents for the legacy integration surfaces that themes and existing sites consume, without copying the legacy implementation's security flaws. Build on the traceable parity matrix: for every legacy integration, record its old behavior, Pinnit behavior, implementation or replacement, and an automated acceptance test. Do not mark an item complete because a similarly named Pinnit feature exists.

## Matrix rows owned by this part

Automatic insertion, theme hooks, AJAX consumers, markup/script extension, and legacy share entry points. See the shared matrix in [Phase 4](04-LEGACY-PARITY.md).

## Parity work

- [ ] Match automatic button insertion behavior and its enable/disable setting, including the legacy distinction between singular posts and pages. Prevent duplicate buttons when a shortcode or block is also present.
- [ ] Restore supported theme integration hooks `gd_mylist_btn` and `gd_mylist_list` with compatible arguments and output behavior, or provide a documented adapter with equivalent results.
- [ ] Provide compatibility adapters for `gd_add_mylist` and `gd_remove_mylist` AJAX actions, including expected response shapes and logged-in/guest flows. Derive identity on the server; ignore or reject client-supplied owner IDs and require appropriate CSRF protection.
- [ ] Preserve the practical styling and JavaScript extension points used by existing themes: legacy wrapper classes/IDs, `myListData` and `myListButton{id}` data contracts, and documented selectors. Implement a safe bridge without `eval()`, inline executable scripts, remote template fetches, or broad external assets.
- [ ] Support legacy share entry points (`?wish={id}` and the `wish_{id}` form) and the existing share actions where safe. Map legacy identifiers to Pinnit share handles without exposing owner IDs or granting writes. Define behavior for expired, unmappable, or revoked links and test it.
- [ ] Add PHP, JavaScript, and browser acceptance coverage for each matrix row closed in this part, including legacy integrations exercised by a fixture theme/plugin. Add regressions for authorization, CSRF, XSS-safe output, share privacy, and duplicate rendering. Where a Part A row's fixture coverage depends on a Part B surface, close it here.
- [ ] Rerun Phase 0 performance scenarios after the parity work in both parts. Keep assets conditional, list reads bounded, and query growth flat; record any measured tradeoffs against the legacy baseline.
- [ ] Write `docs/legacy-compatibility.md` with the completed matrix, setup examples, intentionally safer behavior, migration limits, and any deviation. Any feature that cannot be provided safely needs an explicit user decision before this phase closes.

## Exit criteria (Part B)

- [ ] Every integration matrix row (automatic insertion, theme hooks, AJAX consumers, markup/script extension, legacy share entry points) has an implemented equivalent and a passing acceptance test, or a user-approved replacement is recorded.
- [ ] Legacy shortcodes, theme hooks, automatic insertion, AJAX consumers, styling/script integrations, supported post types, settings, and share entry points are all covered by the compatibility matrix.
- [ ] Security and privacy behavior stays enforced at Pinnit's server/API boundaries; no vulnerable legacy mechanism is reproduced.
- [ ] Phase 0 performance baselines are rechecked and agreed thresholds remain satisfied.
- [ ] Compatibility guidance (`docs/legacy-compatibility.md`) accurately states what existing GD Mylist site owners must change, if anything.

## Gate

Do not begin Phase 5 until every matrix row has evidence and every deviation from feature parity has the user's explicit approval.
