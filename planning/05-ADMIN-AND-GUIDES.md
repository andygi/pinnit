# Phase 5 — Admin usability and basic-user documentation

## Prerequisites

Phase 4 parity exit criteria are met. The feature set, compatibility adapters, settings contract, migration workflow, and security boundaries are stable.

## Objective

Make Pinnit understandable to a first-time WordPress site owner. The admin experience and documentation should explain the available choices in plain language and guide users through setup, daily use, migration, sharing, and data removal without requiring developer knowledge.

## Admin experience

- [ ] Review the existing `Settings > Pinnit` screen against all GD Mylist settings and approved Pinnit behavior. Keep the screen focused and group settings by a task users understand.
- [ ] Add plain-language help for guest lists, automatic button placement, allowed content types, sharing, icon choices, migration, and uninstall retention. Explain practical effects before users change a setting.
- [ ] Add a guided first-use path or contextual setup panel that explains how to add the button/list, choose content types, and enable guest/sharing features.
- [ ] Make legacy migration discoverable and user-initiated. Explain what will be imported, how guest-cookie matching works, how long it may take, and how to verify the result. Show progress, skipped rows, failures, and retry guidance without exposing tokens or private identifiers.
- [ ] Improve input labels, descriptions, defaults, validation feedback, save confirmation, error recovery, keyboard flow, screen-reader announcements, and mobile/admin narrow-screen layouts.
- [ ] Keep capability checks, nonce checks, and server-side validation in place for every admin operation. Test both authorized and denied paths.
- [ ] Add PHP/JS tests and browser coverage for first-run setup, settings changes, migration start/progress/retry, and keyboard-accessible use.

## Basic-user documentation

- [ ] Create a task-oriented guide under `docs/user-guide.md` for installing/activating Pinnit, adding buttons and lists, choosing posts/pages/products, using the block and shortcodes, and checking the site as a visitor.
- [ ] Replace the stale development-scaffold wording in the project README and planned release readme with accurate, audience-appropriate instructions; keep developer setup separate from the basic-user guide.
- [ ] Explain guest versus logged-in lists, sharing and revoking links, privacy/retention, migration from GD Mylist, and what happens on deactivation and uninstall.
- [ ] Add troubleshooting for missing buttons, empty lists, guest cookies, cache/plugin conflicts, unavailable posts, migration skips/failures, and JavaScript-disabled pages.
- [ ] Include copy-ready shortcode examples, clear block steps, screenshots of the actual current UI, and a concise FAQ. Write for a nondeveloper WordPress administrator; define unavoidable technical terms.
- [ ] Align the guide with the compatibility matrix and release readme. Do not promise support for a legacy surface that Phase 4 did not approve and test.
- [ ] Walk through the guide using common first-time-admin tasks. Record confusing steps and revise until every task can be completed without reading source code or REST API documentation.

## Exit criteria

- [ ] The admin panel exposes the agreed legacy-equivalent settings and migration workflow with understandable descriptions and actionable errors.
- [ ] Admin features pass PHP, JavaScript, browser, authorization, accessibility, and responsive-layout checks.
- [ ] A nondeveloper-oriented guide covers setup, everyday use, legacy migration, sharing/privacy, troubleshooting, and uninstall.
- [ ] Screenshots and examples match the implementation and the compatibility matrix.
- [ ] A first-time-admin walkthrough completes the documented tasks without developer-only assumptions.

## Gate

Do not begin the WordPress.org release phase until admin and user-documentation exit criteria are met.
