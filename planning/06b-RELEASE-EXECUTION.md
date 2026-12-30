# Phase 6B — WordPress.org release execution

Second half of Phase 6. Ordered after [Phase 6A — Release preparation](06a-RELEASE-PREPARATION.md); **do not start until the 6A gate is passed** (user-approved preparation, built and tested release ZIP, filled-in information checklist below).

This phase is the step-by-step runbook for submitting Pinnit to WordPress.org and publishing the first release, plus the collected list of every account, credential, and URL involved.

## Information checklist — fill in before starting

Collect everything in one place before touching WordPress.org. **Store actual credentials in a password manager, never in this repository or any file in it.** This table uses placeholders on purpose.

| # | Item | Value / where it lives | Notes |
|---|---|---|---|
| 1 | WordPress.org username | `gekode` | The account that owns and manages the listing; the submission and the Plugin Team review run under gekode. **Corrected 2026-12-20:** the 6A gate and this checklist initially recorded `andygi`, but the ZIP was submitted under gekode and the review email is addressed to gekode. |
| 2 | WordPress.org account email | _<fill in>_ | Working address; approval and SVN instructions arrive here. |
| 3 | WordPress.org password (web/forums) | _password manager_ | Normal WordPress.org login. |
| 4 | SVN password | _password manager, created after approval_ | Set separately in WordPress.org account settings once the plugin is approved; used only for `svn` commits. |
| 5 | Approved plugin slug | `pinnit` (confirmed at the 6A gate) | Generated from `Plugin Name` and shown on the submission screen; one-time change possible before review begins. |
| 6 | Plugin directory page URL (after approval) | `https://wordpress.org/plugins/pinnit/` | **Assigned at submission (2026-12-15)**; non-operational until review approval. Becomes live at the first SVN code commit. **Live since 2026-12-30** (first SVN code commit, r3903869). |
| 7 | WordPress.org profile URL | `https://profiles.wordpress.org/gekode/` | Shows the listing once published. (Account corrected 2026-12-20, see row 1.) |
| 8 | SVN repository URL (after approval) | `https://plugins.svn.wordpress.org/pinnit/` | Emailed with approval 2026-12-30; checked out 2026-12-30 (r3903854); release committed as r3903869. |
| 9 | Submission URL | `https://wordpress.org/plugins/developers/add/` | Official Add Plugin page. |
| 10 | GitHub repository URL | `https://github.com/andygi/pinnit` | Development source of truth; stays the canonical repo. |
| 11 | Release ZIP path (local) | `/Users/test/lavori/github/pinnit/pinnit-1.0.0.zip` (sha1 `33956bb7…`) | Clean-install-tested; rebuilt 2026-12-15 with the Plugin Check fixes and the standalone-uninstall fix (see task 2 notes). **Re-uploaded to the submission page 2026-12-15** — the reviewer will see this build. Rebuilt 2026-12-20 with the review round 1 fixes; clean-install tested on the dev site (activated without errors, both tables verified, frontend rendered). Rebuilt once more after the user finalized the readme copy (`Contributors: gekode` only) — readme-only change, no code changed since the clean-install test; the ZIP's `readme.txt` verified identical to the repo. **Re-uploaded to the submission page 2026-12-20** with an Additional Information note summarizing the fixes — this is the build the reviewer sees now. |
| 12 | SVN checkout path (local) | `/Users/test/lavori/github/pinnit/pinnit-wporg` | Separate from the Git checkout; used only for releases. |
| 13 | Release version number | `1.0.0` | Must match the plugin header `Version:` and `Stable tag:`. |
| 14 | Support owner (who answers the forum) | `gekode` (alone, ad-hoc cadence — 6A task 5) | Assigned in 6A task 5; follows the owner-account correction to gekode (2026-12-20, see row 1). |
| 15 | Tooling check | 2026-12-15: svn 1.14.0, pnpm 12.21.0, Docker 29.10.1 — all working | SVN client installed; pnpm and Docker working. SVN used for the 1.0.0 release commit on 2026-12-30 (see Tasks). |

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

## Review rounds

### Round 1 — AUTOPREREVIEW (received 2026-12-20)

The Plugin Team pended the submission with an automated pre-review (Review ID AUTOPREREVIEW, pinnit/gekode/20Dec26); the reviewer tested the submitted ZIP on Playground. **90 days to address the issues or the submission is closed.** Process constraints from the email: reply on the same email thread (never a new email or duplicate submission), keep the reply brief and to the point (no change list), and upload the corrected ZIP via the Plugin Submission page.

Findings and the fixes agreed with the user (2026-12-20):

1. **Description inconsistency (`readme.txt`).** The Description says guest wishlists live in the visitor's browser while the Privacy section says wishlists are stored in the site's database. Fix the copy so both sections explicitly distinguish member lists (stored in the site database) from guest lists (browser cookie only, 30-day expiry). Also fix the Installation reference to `docs/user-guide.md` "in the plugin folder": that file is not shipped in the ZIP. Point to the online walkthrough (https://www.gekode.eu/pinnit) instead; the repo `docs/` folder stays development-only.
2. **Contributors.** `readme.txt` lists `Contributors: andygi`, but the owner account is `gekode`. Add `gekode` to the Contributors list.
3. **Source-code access (Guidelines 1, 4).** The ZIP ships only compiled `build/` assets and the readme had no development-location link. Add a readme link to the public source repository (https://github.com/andygi/pinnit).
4. **Network activation breaks subsites.** On multisite network activation `Schema::install()` creates tables only for the current site and `Schema::maybe_upgrade()` skips users without `manage_network`, so wishlists fail on subsites. **User decision (2026-12-20): keep the v1 single-site scope and block network activation** — detect network activation in the activation hook and deactivate with an explanatory message instead of failing.

Before replying: apply all four fixes, re-run the full verification suite (`pnpm build`, `pnpm lint:js`, `pnpm lint:js:wp`, `pnpm test:js`, `pnpm test:php`, `pnpm lint:php`, `pnpm test:e2e`), rebuild and clean-install test the ZIP, re-upload it on the submission page, then send a brief reply on the review email thread. Any readme copy change follows the 6A gate principle: show the new wording to the user for approval.

**Status 2026-12-20: answered.** All four fixes applied and verified (full suite green), the readme copy approved by the user, the ZIP re-uploaded on the submission page with an Additional Information note, and a brief reply sent on the thread (including the single-site scope clarification for the network-activation finding). Awaiting the reviewer's next response — on approval, proceed to the SVN steps below; on further findings, open a new round here. **Status 2026-12-30: APPROVED.** The approval email arrived 2026-12-30 ("Congratulations, the plugin hosting request for Pinnit has been approved"; SVN username `gekode`, case-sensitive); the SVN release steps below were executed the same day (see Tasks).

## Tasks

- [ ] Checklist filled in; credentials stored in a password manager. — All locally-fillable rows are filled (2026-12-15); rows 2–4 (account email, passwords) are yours to store in a password manager; step 1 pre-flight otherwise complete.
- [x] ZIP submitted; slug confirmed; review feedback answered on the same submission. — **Submitted 2026-12-15; Plugin Directory Team acknowledgment received; review round 1 answered 2026-12-20; APPROVED 2026-12-30 — slug `pinnit` confirmed and live at https://wordpress.org/plugins/pinnit/.** Slug/permalink assigned as expected: `https://wordpress.org/plugins/pinnit/` (URL non-operational until review approval; slug can still change once after human review, and cannot change after approval — it matches row 5, so no action needed). Review timing: queue length and estimates are shown on the Plugin Submission page; no exact date is given. Points from the acknowledgment email to act on / remember:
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
- [x] Review round 1 fixes applied, verified, ZIP re-uploaded, and brief reply sent on the AUTOPREREVIEW thread (see Review rounds). — Opened 2026-12-20; the 90-day window runs from the review email. **Progress 2026-12-20:** all four fixes implemented (readme.txt copy + Contributors + source link + multisite FAQ; network-activation block in `pinnit.php`; two new activation tests in `LifecycleTest`). Full suite green: `pnpm test:php` 111 tests/452 assertions, `pnpm test:js` 44, `pnpm test:e2e` 12, `pnpm lint:php` clean, PHPCS clean on all changed files (the tests ruleset still reports only the pre-existing gitignored `tests/e2e/tmp/seed.php` artifact). ZIP rebuilt and clean-install tested on the dev site (final sha1 in row 11). Also fixed `tests/e2e/global-setup.mjs` login: the WP 7.2 login page runs password-field scripts that break Playwright's `fill()`; credentials are now set via `page.evaluate()` before clicking Log In. **Readme copy approved by the user 2026-12-20** (final: `Contributors: gekode` only, per the user's edit); ZIP rebuilt with the approved readme (sha1 `33956bb7…`, row 11). **Completed 2026-12-20:** the ZIP was re-uploaded on the Plugin Submission page with the Additional Information note and the brief reply was sent on the AUTOPREREVIEW email thread. Now waiting for the reviewer's next response; on approval, continue with the SVN steps below.
- [x] SVN checkout, trunk staging, top-level `assets/`, version tag created and committed. — **Done 2026-12-30:** checked out r3903854 to `pinnit-wporg`; `trunk/` staged with the 30 files of the approved ZIP (verified byte-identical to `review-round-1-fixes` @ `9e32e95`); top-level `assets/` filled with the nine 6A-approved files; `tags/1.0.0` copied from trunk (`Version:` and `Stable tag:` both 1.0.0). Committed by the user as **r3903869 "Release 1.0.0"** with interactive `gekode` credentials — the Mac's cached SVN credential belonged to `andygi` and was bypassed with `--username gekode --force-interactive`; no credentials stored in the repo or this file.
- [x] Publication verified end to end (page, download, clean install, support forum). — **Verified 2026-12-30:** all four URLs return HTTP 200 — the plugin page (title "Pinnit – WordPress plugin"), the SVN-served `trunk/readme.txt` (`Contributors: gekode`, `Stable tag: 1.0.0`), `https://downloads.wordpress.org/plugin/pinnit.1.0.0.zip`, and the support forum. The wp.org-generated download ZIP was diffed file-for-file against the clean-install-tested local ZIP: identical, so the 2026-12-20 clean-install evidence carries over. Optional remaining manual check: install from WordPress Admin on a clean site.
- [x] Release/versioning and maintenance cadence documented. — **Recorded 2026-12-30 (user-approved):** bump `Tested up to` with each new WordPress major release; ship bugfix/security releases as needed using the trunk-update → tag → commit SVN cycle (step 6); support forum triaged ad-hoc by `gekode` (6A task 5). First "Tested up to" bump due with the next WordPress major.

## Exit criteria

- [x] The plugin page is live and matches the 6A-approved copy and assets. — Live since 2026-12-30 (r3903869); the served readme matches the approved copy; banners, icons, and screenshots committed to the SVN top-level `assets/`.
- [x] The published version downloads from the directory and installs cleanly. — Download verified 2026-12-30; the wp.org-generated ZIP is file-identical to the clean-install-tested build (2026-12-20 evidence). Optional manual clean-site install remains as a final sanity check.
- [x] Compatibility metadata reflects actual CI coverage. — `Tested up to: 7.2` matches the WP 7.2 dev-site verification (2026-12-15 pre-flight and 2026-12-20 round-1 full-suite runs); CI covers the declared WP 6.6 / PHP 8.3 minimum via wp-env.
- [x] Support ownership active; monitoring in place. — Owner `gekode` (6A task 5, ad-hoc); support forum live since 2026-12-30; ongoing monitoring of the forum and review email is the owner's responsibility (release step 8).

## Official references

- [Submit and maintain a WordPress.org plugin](https://developer.wordpress.org/plugins/wordpress-org/planning-submitting-and-maintaining-plugins/)
- [WordPress.org plugin developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [Using Subversion for plugin releases](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/)
- [Plugin directory assets and their SVN location](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
- [Readme standard](https://wordpress.org/plugins/readme.txt) — the format `readme.txt` must follow
- [Optional WordPress.org MCP workflow](https://developer.wordpress.org/plugins/wordpress-org/using-the-mcp-server/)
