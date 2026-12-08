# Phase 6 — WordPress.org release and maintenance

## Prerequisites

Phases 0–5 and [05B](05b-BUTTON-CUSTOMIZATION.md) exit criteria are met, including full legacy parity, the admin/basic-user guide, and button customization (icon choice, editable labels, shared button classes). Do not submit a listing or release artifact until the final policy and compatibility reviews are current. Do not make claims that Pinnit fixes or succeeds GD Mylist; seek Plugin Team guidance before submission if such a continuity claim or policy question is introduced.

## Accounts and software

- **WordPress.org account:** use the account that will own/manage the listing, with a working email address. After approval, set a WordPress.org SVN password in account settings.
- **GitHub + Git:** GitHub hosts the development source; Git is used for normal development and review. WordPress.org SVN is a separate release destination.
- **Node.js + pnpm:** Pinnit's build/release scripts use pnpm only. Pin pnpm in `package.json`, commit `pnpm-lock.yaml`, and use frozen-lockfile installs.
- **PHP + Composer:** needed for PHP tooling/tests if these are not run entirely inside the project Docker environment.
- **Docker:** needed for the planned disposable `wp-env` WordPress integration/browser environment.
- **Subversion client (`svn`):** needed after plugin approval to upload releases. The command-line client is sufficient; a GUI such as SmartSVN is optional. Do not use SVN as the development source repository.
- **ZIP tool:** needed to create the initial installable submission package. The package must be production-ready and under the current 10 MB limit.
- **Optional WordPress.org MCP:** can help validate the readme, submit a review package, and inspect review status if an MCP connection is available. It is not required; the web submission form and SVN client cover the workflow.

## WordPress.org publishing path

1. **Prepare the candidate in GitHub.** Finish CI, license/security/privacy/accessibility reviews, migration tests, and version metadata. Build the production assets with pnpm. Make a clean ZIP installable through WordPress Admin → Plugins → Add New → Upload Plugin. The ZIP should contain one top-level folder named for the development candidate slug (currently `pinnit`), with the main plugin PHP file and `readme.txt` directly inside that folder; do not add an extra repository/build folder level. Rename it to match the confirmed WordPress.org slug if that changes during submission. Exclude `.git`, `node_modules`, test data, secrets, and unrelated development files. Inspect and install this exact ZIP on a clean disposable WordPress site.
2. **Submit the ready ZIP and confirm the proposed slug.** Sign in to the intended WordPress.org owner account and upload the complete ZIP through the official Add Plugin page. WordPress.org generates the proposed permalink slug from `Plugin Name` in the main plugin file and shows it during submission. Check availability and trademark/name concerns at this point. If needed, use the submission page's one-time slug change before review begins, then update the package folder, text domain, plugin metadata, readme, and repository references to match and upload the corrected ZIP. Do not start review until the slug and legacy relationship questions from Phase 0 are resolved. Respond to reviewer feedback on the same submission; do not create duplicate submissions.
3. **Wait for approval and repository details.** WordPress.org creates the plugin's SVN repository after approval and emails access instructions. Confirm the final slug and account permissions. Create/set an SVN-specific password in WordPress.org account settings if prompted/needed.
4. **Check out the WordPress.org SVN repository.** Replace `<slug>` with the approved slug and use the exact URL supplied by WordPress.org:

   ```sh
   svn checkout https://plugins.svn.wordpress.org/<slug> pinnit-wporg
   ```

   This checkout is only for releases. Keep GitHub as the development source of truth.
5. **Stage the first release.** Put the plugin files directly in `trunk/` (the main plugin PHP file and `readme.txt` must be at the top level of `trunk/`). Put directory banner/icon/screenshots in the top-level `assets/` directory beside `trunk/` and `tags/`; do not put directory screenshots in `trunk/assets/`. Do not upload the submission ZIP itself. Check `svn status` and review every added/changed file before committing.
6. **Create and publish the version tag.** Ensure the plugin header version and `Stable tag` in `trunk/readme.txt` match the release. Copy trunk to a versioned tag and commit the reviewed files, for example:

   ```sh
   svn copy trunk tags/1.0.0
   svn status
   svn commit -m "Release 1.0.0"
   ```

   Use the version actually selected for the first release. The first SVN code commit makes the plugin available in the directory, so treat it as a public launch and commit only when ready. WordPress.org generates the downloadable ZIP from SVN; future releases repeat the trunk update, tag, and commit process.
7. **Verify publication.** Check the directory page/readme/assets, install from WordPress Admin on a clean site, confirm the served version and update path, and monitor the WordPress.org review/support channels.

Before every SVN commit, confirm that the exact files and version are ready for public distribution. Never commit secrets, local config, debug output, test databases, or files not prepared for users.

## Official publishing references

- [Submit and maintain a WordPress.org plugin](https://developer.wordpress.org/plugins/wordpress-org/planning-submitting-and-maintaining-plugins/)
- [WordPress.org plugin developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [Using Subversion for plugin releases](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/)
- [Plugin directory assets and their SVN location](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
- [Plugin ZIP/build output conventions](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/)
- [Optional WordPress.org MCP workflow](https://developer.wordpress.org/plugins/wordpress-org/using-the-mcp-server/)


## Tasks

- [ ] Prepare Pinnit plugin header, `readme.txt`, changelog, privacy/data-retention copy, support path, and accurate setup/use instructions.
- [ ] Align version, license, text domain, PHP/WordPress requirements, and project URLs across plugin header, readme, Composer/pnpm metadata, and source repository.
- [ ] Prepare listing icon, banner, and screenshots showing the actual interface; confirm asset rights and license provenance.
- [ ] Verify all bundled code, fonts, icons, source maps, licenses/notices, and human-readable source/build documentation.
- [ ] Build the exact release zip; inspect contents for development dependencies, secrets, caches, local environment files, and unrelated files.
- [ ] Run clean install, upgrade, user-initiated legacy migration, multisite scenarios if supported, deactivation retention, uninstall, and rollback against disposable data.
- [ ] Re-run and record the Phase 4 WordPress personal-data exporter/eraser and guest-list clearing/retention tests against the accepted privacy decisions.
- [ ] Recheck current WordPress.org submission and plugin guidelines, privacy, security, accessibility, and performance evidence; confirm any continuity wording with the Plugin Team before using it.
- [ ] Require all CI checks, security review findings, migration tests, and release criteria to be signed off before submission.
- [ ] Submit through the approved WordPress.org process and monitor review feedback and support channels after approval.
- [ ] Document release/versioning, dependency update cadence, support ownership, security response, and maintenance responsibilities.

## Exit criteria

- [ ] The inspected zip matches the tested commit and contains only intended release files.
- [ ] Compatibility metadata reflects actual CI coverage.
- [ ] All release checks are recorded, and any Plugin Team/Directory requirements are satisfied.
- [ ] Support and ongoing maintenance ownership are assigned.
