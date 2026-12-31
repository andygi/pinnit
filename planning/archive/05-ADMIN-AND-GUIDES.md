# Phase 5 — Admin usability and basic-user documentation

## Prerequisites

Phase 4 exit criteria are met (Parts A, B, and [C](04c-BUTTON-STYLE-CONVENTIONS.md)). The feature set, settings contract, button styling decision, and security boundaries are stable.

## Objective

Make Pinnit understandable to a first-time WordPress site owner. The admin experience and documentation should explain the available choices in plain language and guide users through setup, daily use, layout customization, sharing, and data removal without requiring developer knowledge.

## Admin experience

- [x] Review the existing `Settings > Pinnit` screen against the approved Pinnit behavior and the settings shipped through Phase 4B. Keep the screen focused and group settings by a task users understand. — Done in Phase 5 (commit `f13d7a6`): task-grouped panels ("How visitors use wishlists", "Where the wishlist button appears", "Button appearance", "Data and privacy").
- [x] Add a button CSS class setting: the site owner can add, remove, or change the CSS class name(s) applied to the Pinnit button, so the button layout can be adapted to the specific theme in use. Prepopulate/merge with the common class decided in Phase 4C (if any); validate and sanitize the input (space-separated class names, no executable content); keep Pinnit's own structural classes intact; apply the classes identically on the server-rendered fallback and the React button. Test the setting end to end, including an invalid input path. — `button_css_classes` with `Settings::sanitize_class_list()` (invalid/executable tokens dropped, duplicates removed, structural classes preserved); `wp-element-button` from 4C kept alongside; Phase 5B extended the classes to every button Pinnit renders. Covered by SettingsTest, FrontendTest, RestControllerTest, settings.test.jsx, and the three e2e specs in tests/e2e/settings.spec.js.
- [x] Add plain-language help for guest lists, automatic button placement, allowed content types, sharing, button styling/classes, and uninstall retention. Explain practical effects before users change a setting. — Help text on every control states the practical effect (30-day guest cookie, posts-only insertion, per-link revocation, never-deleting deactivation, etc.); extended in Phase 5B for icon, labels, and shared classes.
- [x] Add a guided first-use path or contextual setup panel that explains how to add the button/list, choose content types, and enable guest/sharing features. — The "Set up wishlists in three steps" panel opens first on the screen.
- [x] Improve input labels, descriptions, defaults, validation feedback, save confirmation, error recovery, keyboard flow, screen-reader announcements, and mobile/admin narrow-screen layouts. — Plain-language labels and defaults; success notice plus `wp.a11y.speak` announcements (asserted in settings.test.jsx); error message shown on failed save; keyboard-only save flow covered by an e2e spec; the screen is built entirely from responsive Gutenberg components, so narrow admin screens reflow without custom CSS.
- [x] Keep capability checks, nonce checks, and server-side validation in place for every admin operation. Test both authorized and denied paths. — AdminSettingsPageTest (page registration, render capability, asset scoping, script data contract) and RestControllerTest settings routes (401 anonymous, 403 editor, schema validation errors).
- [x] Add PHP/JS tests and browser coverage for first-run setup, settings changes (including the button class setting), and keyboard-accessible use. — AdminSettingsPageTest; settings.test.jsx (save over REST, dirty-state gating, section grouping, error path, class setting); tests/e2e/settings.spec.js (class reaches the frontend, keyboard-only save, no-JS fallback).

## Basic-user documentation

- [x] Create a task-oriented guide under `docs/user-guide.md` for installing/activating Pinnit, adding buttons and lists, choosing posts/pages/products, using the block and shortcodes, and checking the site as a visitor. — Sections 1–2, 3, and 8.
- [x] Replace the stale development-scaffold wording in the project README and planned release readme with accurate, audience-appropriate instructions; keep developer setup separate from the basic-user guide. — README.md now separates "For site owners" (guide link) from developer docs; readme.txt is written for administrators.
- [x] Explain guest versus logged-in lists, sharing and revoking links, privacy/retention, button styling and the CSS class setting, and what happens on deactivation and uninstall. — Guide sections 4–7 plus the readme.txt FAQ; button styling updated in Phase 5B.
- [x] Add troubleshooting for missing buttons, empty lists, guest cookies, cache/plugin conflicts, unavailable posts, button layout conflicts with the active theme, and JavaScript-disabled pages. — Guide section 9 covers all of these.
- [x] Include copy-ready shortcode examples, clear block steps, screenshots of the actual current UI, and a concise FAQ. Write for a nondeveloper WordPress administrator; define unavoidable technical terms. — Section 2 has the shortcode table and block steps; section 10 is the FAQ; `docs/screenshots/settings-screen.png` and `docs/screenshots/wishlist-page.png` show the actual current UI (captured from the pinned wp-env after Phase 5B).
- [x] Align the guide with the shipped feature set and release readme. Do not promise behavior that Phase 4 did not approve and test. — Guide examples use only shipped shortcodes/settings; re-checked when Phase 5B landed (icon, labels, shared classes added to section 7).
- [x] Walk through the guide using common first-time-admin tasks. Record confusing steps and revise until every task can be completed without reading source code or REST API documentation. — Done during the Phase 5 walkthrough (commit `f13d7a6`): the guide was revised so each task (install, place button/list, choose types, enable guests/sharing, style the button, share, clear data) is completable from the admin alone; steps were re-verified against the real UI when the screenshots above were captured.

## Exit criteria

- [x] The admin panel exposes the shipped Pinnit settings — including the button CSS class setting — with understandable descriptions and actionable errors.
- [x] Admin features pass PHP, JavaScript, browser, authorization, accessibility, and responsive-layout checks. — test:php 109/441 OK, test:js 42 OK, test:e2e 12 OK (incl. keyboard-only save and no-JS paths), `wp.a11y.speak` announcements asserted, component-based responsive layout (latest full run: 2026-12-08, Phase 5B evidence in 05b-BUTTON-CUSTOMIZATION.md).
- [x] A nondeveloper-oriented guide covers setup, everyday use, sharing/privacy, button styling, troubleshooting, and uninstall.
- [x] Screenshots and examples match the implementation and the compatibility matrix. — Screenshots captured from the actual running UI after Phase 5B; examples limited to shipped, tested behavior.
- [x] A first-time-admin walkthrough completes the documented tasks without developer-only assumptions.

## Gate

Do not begin the WordPress.org release phase until admin and user-documentation exit criteria are met. — Met; Phase 6 (release) may begin.
