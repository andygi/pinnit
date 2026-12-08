# Phase 5 — Admin usability and basic-user documentation

## Prerequisites

Phase 4 exit criteria are met (Parts A, B, and [C](04c-BUTTON-STYLE-CONVENTIONS.md)). The feature set, settings contract, button styling decision, and security boundaries are stable.

## Objective

Make Pinnit understandable to a first-time WordPress site owner. The admin experience and documentation should explain the available choices in plain language and guide users through setup, daily use, layout customization, sharing, and data removal without requiring developer knowledge.

## Admin experience

- [ ] Review the existing `Settings > Pinnit` screen against the approved Pinnit behavior and the settings shipped through Phase 4B. Keep the screen focused and group settings by a task users understand.
- [ ] Add a button CSS class setting: the site owner can add, remove, or change the CSS class name(s) applied to the Pinnit button, so the button layout can be adapted to the specific theme in use. Prepopulate/merge with the common class decided in Phase 4C (if any); validate and sanitize the input (space-separated class names, no executable content); keep Pinnit's own structural classes intact; apply the classes identically on the server-rendered fallback and the React button. Test the setting end to end, including an invalid input path.
- [ ] Add plain-language help for guest lists, automatic button placement, allowed content types, sharing, button styling/classes, and uninstall retention. Explain practical effects before users change a setting.
- [ ] Add a guided first-use path or contextual setup panel that explains how to add the button/list, choose content types, and enable guest/sharing features.
- [ ] Improve input labels, descriptions, defaults, validation feedback, save confirmation, error recovery, keyboard flow, screen-reader announcements, and mobile/admin narrow-screen layouts.
- [ ] Keep capability checks, nonce checks, and server-side validation in place for every admin operation. Test both authorized and denied paths.
- [ ] Add PHP/JS tests and browser coverage for first-run setup, settings changes (including the button class setting), and keyboard-accessible use.

## Basic-user documentation

- [ ] Create a task-oriented guide under `docs/user-guide.md` for installing/activating Pinnit, adding buttons and lists, choosing posts/pages/products, using the block and shortcodes, and checking the site as a visitor.
- [ ] Replace the stale development-scaffold wording in the project README and planned release readme with accurate, audience-appropriate instructions; keep developer setup separate from the basic-user guide.
- [ ] Explain guest versus logged-in lists, sharing and revoking links, privacy/retention, button styling and the CSS class setting, and what happens on deactivation and uninstall.
- [ ] Add troubleshooting for missing buttons, empty lists, guest cookies, cache/plugin conflicts, unavailable posts, button layout conflicts with the active theme, and JavaScript-disabled pages.
- [ ] Include copy-ready shortcode examples, clear block steps, screenshots of the actual current UI, and a concise FAQ. Write for a nondeveloper WordPress administrator; define unavoidable technical terms.
- [ ] Align the guide with the shipped feature set and release readme. Do not promise behavior that Phase 4 did not approve and test.
- [ ] Walk through the guide using common first-time-admin tasks. Record confusing steps and revise until every task can be completed without reading source code or REST API documentation.

## Exit criteria

- [ ] The admin panel exposes the shipped Pinnit settings — including the button CSS class setting — with understandable descriptions and actionable errors.
- [ ] Admin features pass PHP, JavaScript, browser, authorization, accessibility, and responsive-layout checks.
- [ ] A nondeveloper-oriented guide covers setup, everyday use, sharing/privacy, button styling, troubleshooting, and uninstall.
- [ ] Screenshots and examples match the implementation and the compatibility matrix.
- [ ] A first-time-admin walkthrough completes the documented tasks without developer-only assumptions.

## Gate

Do not begin the WordPress.org release phase until admin and user-documentation exit criteria are met.
