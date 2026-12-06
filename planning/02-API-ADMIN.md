# Phase 2 — REST API and admin

## Prerequisites

Phase 1 exit criteria are met, including stable identity, persistence, and migration contracts.

## Tasks

- [ ] Implement a versioned REST namespace (candidate `pinnit/v1`) with schema validation, explicit permission callbacks, structured responses, and bounded list reads.
- [ ] Cover list, add, remove, settings read/write, pagination, invalid IDs, ineligible/deleted posts, missing/expired CSRF tokens, unauthorized owners, and idempotent remove behavior.
- [ ] Build the settings screen using WordPress admin conventions and `@wordpress/element`; retain Settings API registration/validation where appropriate.
- [ ] Require the appropriate capability for each settings operation; do not let the React interface widen privileges.
- [ ] Enqueue admin assets only on Pinnit's settings screen; use generated asset metadata and WordPress-provided packages.
- [ ] Add translated labels, accessible keyboard/focus behavior, loading/error feedback, and capability rejection handling.
- [ ] Add PHP integration, JS component, and browser coverage for settings save, validation, unauthorized access, and supported keyboard flows.

## Exit criteria

- [ ] Every route has documented authorization and input/output contracts.
- [ ] Admin parity with approved settings requirements is achieved and permission failures are tested.
- [ ] Admin assets load only on the plugin screen; translation and accessibility checks pass.
