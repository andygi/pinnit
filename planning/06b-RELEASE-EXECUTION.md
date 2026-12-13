# Phase 6B — WordPress.org release execution

Second half of Phase 6. Ordered after [Phase 6A — Release preparation](06a-RELEASE-PREPARATION.md); **do not start until the 6A gate is passed** (user-approved preparation, built and tested release ZIP, filled-in information checklist below).

This phase is the step-by-step runbook for submitting Pinnit to WordPress.org and publishing the first release, plus the collected list of every account, credential, and URL involved.

## Information checklist — fill in before starting

Collect everything in one place before touching WordPress.org. **Store actual credentials in a password manager, never in this repository or any file in it.** This table uses placeholders on purpose.

| # | Item | Value / where it lives | Notes |
|---|---|---|---|
| 1 | WordPress.org username | _<fill in>_ | The account that will own and manage the listing. Cannot easily be changed later — confirm before submitting. |
| 2 | WordPress.org account email | _<fill in>_ | Working address; approval and SVN instructions arrive here. |
| 3 | WordPress.org password (web/forums) | _password manager_ | Normal WordPress.org login. |
| 4 | SVN password | _password manager, created after approval_ | Set separately in WordPress.org account settings once the plugin is approved; used only for `svn` commits. |
| 5 | Approved plugin slug | _expected: `pinnit`; confirm at submission_ | Generated from `Plugin Name` and shown on the submission screen; one-time change possible before review begins. |
| 6 | Plugin directory page URL (after approval) | `https://wordpress.org/plugins/<slug>/` | Becomes live at the first SVN code commit. |
| 7 | WordPress.org profile URL | `https://profiles.wordpress.org/<username>/` | Shows the listing once published. |
| 8 | SVN repository URL (after approval) | `https://plugins.svn.wordpress.org/<slug>/` | Emailed with approval; used for the checkout in step 4. |
| 9 | Submission URL | `https://wordpress.org/plugins/developers/add/` | Official Add Plugin page. |
| 10 | GitHub repository URL | `https://github.com/andygi/pinnit` | Development source of truth; stays the canonical repo. |
| 11 | Release ZIP path (local) | _<fill in — e.g. `~/Desktop/pinnit-1.0.0.zip`>_ | The exact, clean-install-tested ZIP from 6A task 4. |
| 12 | SVN checkout path (local) | _<fill in — e.g. `~/lavori/github/pinnit/pinnit-wporg`>_ | Separate from the Git checkout; used only for releases. |
| 13 | Release version number | _<fill in — e.g. `1.0.0`>_ | Must match the plugin header `Version:` and `Stable tag:`. |
| 14 | Support owner (who answers the forum) | _<fill in>_ | Assigned in 6A task 5. |
| 15 | Tooling check | `svn --version`, `pnpm --version`, `docker info` | SVN client installed; pnpm and Docker working. |

## Prerequisites

- Phase 6A gate passed: metadata, readme, assets, and copy approved by the user; the exact release ZIP built, inspected, and clean-install tested.
- All CI checks and release criteria recorded green in 6A.

## Release steps

1. **Final pre-flight.** Confirm every row of the checklist above is filled in and the ZIP is the one tested in 6A. Re-run `pnpm build` if any source changed after the tested build; if it did, repeat the clean-install test. Never commit secrets, local config, debug output, test databases, or files not prepared for users.
2. **Submit the ZIP.** Sign in to the WordPress.org owner account and upload the ZIP at the official Add Plugin page (checklist row 9). WordPress.org shows the proposed slug from `Plugin Name` — confirm it matches row 5, using the one-time slug change now if needed (then update folder, text domain, metadata, readme, and repository references and re-upload). Respond to reviewer feedback on the same submission; do not create duplicate submissions. Do not start review while any Phase 0 legacy-relationship question is unresolved.
3. **Wait for approval; set the SVN password.** Approval arrives by email with the SVN URL. Set the SVN-specific password in account settings (row 4) if prompted.
4. **Check out the SVN repository.** Replace `<slug>` with the approved slug and the URL with the one from the email:

   ```sh
   svn checkout https://plugins.svn.wordpress.org/<slug> pinnit-wporg
   ```

   This checkout is only for releases; GitHub remains the development source.
5. **Stage the first release.** Put the plugin files directly in `trunk/` (main plugin PHP file and `readme.txt` at trunk's top level). Put the banner, icon, and screenshots in the top-level `assets/` directory beside `trunk/` and `tags/` — not in `trunk/assets/`. Do not upload the submission ZIP itself. Review `svn status` and every added/changed file before committing.
6. **Tag and publish.** Ensure the plugin header `Version:` and `Stable tag:` in `trunk/readme.txt` match the release, then:

   ```sh
   svn copy trunk tags/<version>
   svn status
   svn commit -m "Release <version>"
   ```

   The first SVN code commit makes the plugin available in the directory and the plugin page goes live — treat it as the public launch and commit only when ready. WordPress.org generates the downloadable ZIP from SVN; future releases repeat this trunk-update → tag → commit cycle.
7. **Verify publication.** Check the directory page (name, description, banner, icon, screenshots, all readme sections), install from WordPress Admin on a clean site, confirm the served version, and confirm the support forum exists.
8. **Post-release.** Monitor the review email and the support forum; triage per the ownership decided in 6A; schedule the first "Tested up to" bump with the next WordPress release.

## Tasks

- [ ] Checklist filled in; credentials stored in a password manager.
- [ ] ZIP submitted; slug confirmed; review feedback answered on the same submission.
- [ ] SVN checkout, trunk staging, top-level `assets/`, version tag created and committed.
- [ ] Publication verified end to end (page, download, clean install, support forum).
- [ ] Release/versioning and maintenance cadence documented.

## Exit criteria

- [ ] The plugin page is live and matches the 6A-approved copy and assets.
- [ ] The published version downloads from the directory and installs cleanly.
- [ ] Compatibility metadata reflects actual CI coverage.
- [ ] Support ownership active; monitoring in place.

## Official references

- [Submit and maintain a WordPress.org plugin](https://developer.wordpress.org/plugins/wordpress-org/planning-submitting-and-maintaining-plugins/)
- [WordPress.org plugin developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [Using Subversion for plugin releases](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/)
- [Plugin directory assets and their SVN location](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
- [Readme standard](https://wordpress.org/plugins/readme.txt) — the format `readme.txt` must follow
- [Optional WordPress.org MCP workflow](https://developer.wordpress.org/plugins/wordpress-org/using-the-mcp-server/)
