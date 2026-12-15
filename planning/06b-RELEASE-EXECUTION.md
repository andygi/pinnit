# Phase 6B — WordPress.org release execution

Second half of Phase 6. Ordered after [Phase 6A — Release preparation](06a-RELEASE-PREPARATION.md); **do not start until the 6A gate is passed** (user-approved preparation, built and tested release ZIP, filled-in information checklist below).

This phase is the step-by-step runbook for submitting Pinnit to WordPress.org and publishing the first release, plus the collected list of every account, credential, and URL involved.

## Information checklist — fill in before starting

Collect everything in one place before touching WordPress.org. **Store actual credentials in a password manager, never in this repository or any file in it.** This table uses placeholders on purpose.

| # | Item | Value / where it lives | Notes |
|---|---|---|---|
| 1 | WordPress.org username | `andygi` | The account that will own and manage the listing. Cannot easily be changed later — confirm before submitting. |
| 2 | WordPress.org account email | _<fill in>_ | Working address; approval and SVN instructions arrive here. |
| 3 | WordPress.org password (web/forums) | _password manager_ | Normal WordPress.org login. |
| 4 | SVN password | _password manager, created after approval_ | Set separately in WordPress.org account settings once the plugin is approved; used only for `svn` commits. |
| 5 | Approved plugin slug | `pinnit` (confirmed at the 6A gate) | Generated from `Plugin Name` and shown on the submission screen; one-time change possible before review begins. |
| 6 | Plugin directory page URL (after approval) | `https://wordpress.org/plugins/pinnit/` | **Assigned at submission (2026-12-15)**; non-operational until review approval. Becomes live at the first SVN code commit. |
| 7 | WordPress.org profile URL | `https://profiles.wordpress.org/andygi/` | Shows the listing once published. |
| 8 | SVN repository URL (after approval) | `https://plugins.svn.wordpress.org/pinnit/` | Emailed with approval; used for the checkout in step 4. |
| 9 | Submission URL | `https://wordpress.org/plugins/developers/add/` | Official Add Plugin page. |
| 10 | GitHub repository URL | `https://github.com/andygi/pinnit` | Development source of truth; stays the canonical repo. |
| 11 | Release ZIP path (local) | `/Users/test/lavori/github/pinnit/pinnit-1.0.0.zip` (sha1 `954eb886…`) | Clean-install-tested; rebuilt 2026-12-15 with the Plugin Check fixes and the standalone-uninstall fix (see task 2 notes). **Re-uploaded to the submission page 2026-12-15** — the reviewer will see this build. |
| 12 | SVN checkout path (local) | `/Users/test/lavori/github/pinnit/pinnit-wporg` | Separate from the Git checkout; used only for releases. |
| 13 | Release version number | `1.0.0` | Must match the plugin header `Version:` and `Stable tag:`. |
| 14 | Support owner (who answers the forum) | `andygi` (alone, ad-hoc cadence — 6A task 5) | Assigned in 6A task 5. |
| 15 | Tooling check | 2026-12-15: svn 1.14.0, pnpm 12.21.0, Docker 29.10.1 — all working | SVN client installed; pnpm and Docker working. |

**Pre-flight execution note (2026-12-15, step 1 complete except credential rows).** The 6A-tested ZIP predated the `Tested up to: 7.2` / `woocommerce` tag readme changes, so per the runbook it was rebuilt from the clean tree at `48dae03` and the clean-install test was repeated end to end on the wp-env dev site: installed as folder `pinnit`, activated, wishlist page and auto-inserted no-JS button verified logged-out, uninstalled with data preserved. (The first smoke check after the WordPress 7.2 upgrade briefly showed no auto-inserted button — leftover dev-site state from an e2e settings test that timed out mid-run, not a plugin issue; restoring `auto_insert_button` fixed it. Note for later: an interrupted e2e run can leave dev-site settings mutated.)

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

- [ ] Checklist filled in; credentials stored in a password manager. — All locally-fillable rows are filled (2026-12-15); rows 2–4 (account email, passwords) are yours to store in a password manager; step 1 pre-flight otherwise complete.
- [ ] ZIP submitted; slug confirmed; review feedback answered on the same submission. — **Submitted 2026-12-15; Plugin Directory Team acknowledgment received.** Slug/permalink assigned as expected: `https://wordpress.org/plugins/pinnit/` (URL non-operational until review approval; slug can still change once after human review, and cannot change after approval — it matches row 5, so no action needed). Review timing: queue length and estimates are shown on the Plugin Submission page; no exact date is given. Points from the acknowledgment email to act on / remember:
  - **Plugin Check:** the team encourages running the Plugin Check plugin before/at review. **Run 2026-12-15** (`wp plugin check pinnit` on the release ZIP installed under its real slug): **0 errors, 25 warnings** — all warnings are direct-database-call notices inherent to Pinnit's custom tables (`DirectQuery`, `NoCaching`, one `SchemaChange` for `dbDelta` table creation). Note: checking the dev checkout named `pinnit-repo` produces 72 false-positive `TextDomainMismatch` errors because Plugin Check infers the expected text domain from the folder name; always check the plugin installed as `pinnit`. Two actionable findings were fixed (see below).
  - **Fixes applied after the Plugin Check run (uncommitted in Git yet):**
    1. Removed the `Domain Path: /languages` header — the ZIP ships no `languages/` folder and wp.org hosts the translations (`plugin_header_nonexistent_domain_path`).
    2. Removed `load_plugin_textdomain()` and its `init` hook (`class-plugin.php`) — redundant for directory-hosted plugins since WP 4.6 (`DiscouragedFunctions.load_plugin_textdomainFound`). `wp_set_script_translations()` calls keep their `languages` path argument, which is harmless.
    3. **Standalone-uninstall fatal (found via Plugin Check session):** `uninstall.php` autoloads `Settings`/`Schema` through the autoloader, which reads `PINNIT_PATH` — a constant defined only in `pinnit.php`, which is NOT loaded during uninstall. Every earlier uninstall in this session had succeeded only by accident: the dev copy `pinnit-repo` was still active in the same CLI process and defined the constant first. A real "delete plugin" on an inactive plugin fataled (data untouched by default, but the fatal would surface in review and breaks "Delete all data on uninstall"). Fixed in `uninstall.php` by defining `PINNIT_PATH` (guarded) before requiring the autoloader; verified end to end: install ZIP with dev copy deactivated → `wp plugin uninstall pinnit` succeeds cleanly. `pnpm test:php` (109/447) and `pnpm test:e2e` (12) re-run green after the fixes.
  - **Action for the user: re-upload `/Users/test/lavori/github/pinnit/pinnit-1.0.0.zip` via the Plugin Submission page** (allowed any time before the review begins) so the reviewer sees the fixed build; commit and push the Git changes first. — **Done 2026-12-15:** the submission page now lists the fixed `pinnit-1.0.0.zip` (version 1.0.0) as the latest submitted file, so the reviewer will see the build with the uninstall fix.
  - **Email deliverability:** the account email must stay operational, without autoresponders, and must not mark team emails as spam — add `plugins@wordpress.org` to the address book / allowlist (especially if using a forwarder, alias, or group list).
  - **Updating the submission:** a new ZIP can be uploaded via the Plugin Submission page before the review begins; any questions go as replies to the same email thread — never a duplicate submission.
  - Reviews are in English only; if no questions, do not reply to the acknowledgment email.
  - Official channels: guidelines https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ , FAQ https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/ , team blog https://make.wordpress.org/plugins/ .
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
