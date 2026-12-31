# Next release — improvement backlog

**Status: collecting (opened 2026-12-31).** Pinnit 1.0.0 is live on WordPress.org. This document collects improvements and fixes for the next release. No release is scheduled — the maintainer decides when to cut it, and nothing here ships before a release is made.

## Target version

**1.0.1** (provisional patch). The final version number, scope, and date are decided when the release is cut. Release mechanics follow the archived [Phase 6B runbook](archive/06b-RELEASE-EXECUTION.md): full verification suite green → release ZIP built and clean-install tested → SVN trunk update → tag → commit → publication verified.

## Backlog

| # | Item | Type | Source | Status |
|---|------|------|--------|--------|
| 1 | `_n()` plural forms for the no-JS list fallback "more items on later pages" string (`Frontend::fallback_list()` in `includes/class-frontend.php`) — correct singular/plural handling for any language | fix / i18n | [PR #15](https://github.com/andygi/pinnit/pull/15) | Merged to `main` 2026-12-31; ships with the next release |

## Adding items

- Open a GitHub issue or add a row to the backlog table via PR.
- Each item should state what changes, why, and any user-visible impact.
- Items stay here until the maintainer freezes the release scope.

## Release checklist (when the time comes)

- [ ] Scope frozen by the maintainer; version number confirmed
- [ ] All backlog items merged to `main`; full verification suite green (`pnpm build`, `pnpm lint:js`, `pnpm lint:js:wp`, `pnpm test:js`, `pnpm test:php`, `pnpm lint:php`, `pnpm test:e2e`)
- [ ] `readme.txt`: `Stable tag` and changelog entry updated
- [ ] Release ZIP built and clean-install tested
- [ ] SVN: trunk update → tag → commit (archived Phase 6B steps 5–6)
- [ ] Publication verified (plugin page, download, support forum)
