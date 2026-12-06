# Phase 3 — Frontend, block, and shortcode

## Prerequisites

Phase 2 exit criteria are met. The API and ownership model are stable.

## Tasks

- [ ] Build frontend button and list React components under `src/frontend/`, mounted only where the feature is present.
- [ ] Register a Pinnit block and retain agreed legacy shortcodes through server-rendered PHP mount points and safe initial props.
- [ ] Implement add/remove, empty/populated, loading/error/retry, pagination, and shared read-only states.
- [ ] Define useful server-rendered fallback when JavaScript fails; preserve documented theme integration hooks only when required.
- [ ] Enqueue assets only for blocks/shortcodes/buttons that render. Replace remote template fetches and broad icon libraries with compact local assets.
- [ ] Add i18n extraction, semantic controls, labels, focus, keyboard interaction, and announced state changes.
- [ ] Test logged-in and guest journeys, sharing, shortcodes, block rendering, large-list pagination, and relevant legacy migration cases in browser tests.
- [ ] Compare against Phase 0 performance baselines and meet agreed thresholds for transfer size, requests, query growth, and render time.

## Exit criteria

- [ ] Shortcode/block behavior and migration compatibility are documented.
- [ ] High-value user journeys pass browser tests for supported browsers and roles.
- [ ] Assets are conditional, lists are bounded/paginated, and performance acceptance criteria are met.
- [ ] Accessibility, localization, and JavaScript-failure fallback criteria pass.
