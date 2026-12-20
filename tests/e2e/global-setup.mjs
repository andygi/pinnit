/**
 * Playwright global setup: fixtures and the admin session.
 *
 * Creates the shortcode test page, seeds pinned items, and saves an
 * authenticated admin storage state for tests that need a logged-in view.
 *
 * @package
 */

import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from '@playwright/test';

const ADMIN_URL = 'http://localhost:8888';
const PAGE_SLUG = 'pinnit-e2e';
const AUTH_DIR = path.join( process.cwd(), 'tests/e2e/.auth' );
const STORAGE_STATE = path.join( AUTH_DIR, 'admin.json' );

/**
 * Run a wp-cli command inside the wp-env tests-cli container.
 *
 * @param {string} command wp command without the leading `wp`.
 * @return {string} Command output.
 */
function wp( command ) {
	return execSync( `pnpm exec wp-env run cli --env-cwd=wp-content/plugins/pinnit-repo wp ${ command }`, {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} ).trim();
}

/**
 * Idempotently prepare fixtures.
 *
 * @return {Promise<void>}
 */
export default async function globalSetup() {
	// The legacy plugin must not interfere (cookies, the_content filter).
	execSync( 'pnpm exec wp-env run cli wp plugin deactivate gd-mylist 2>/dev/null || true', {
		stdio: 'ignore',
	} );

	// Test page with a button and a list with the share box.
	const existing = wp( `post list --post_type=page --name=${ PAGE_SLUG } --field=ID --format=ids` );
	for ( const id of existing.split( /\s+/ ).filter( Boolean ) ) {
		wp( `post delete ${ id } --force` );
	}
	const pageId = wp(
		`post create --post_type=page --post_name=${ PAGE_SLUG } ` +
			'--post_title="Pinnit E2E" --post_status=publish ' +
			'--post_content="[pinnit_button][pinnit_list share_box=\\"yes\\" show_count=\\"yes\\"]" --porcelain'
	);
	if ( ! /^\d+$/.test( pageId ) ) {
		throw new Error( `Could not create the test page: ${ pageId }` );
	}

	// 100 pinnable posts; admin pins them all (5 list pages at 20/page).
	// Truncate Pinnit storage first: stale rows for deleted posts would
	// otherwise inflate the counted total on every rerun.
	const seed = `
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . Pinnit\\Schema::items_table() );
		$wpdb->query( 'TRUNCATE TABLE ' . Pinnit\\Schema::shares_table() );
		Pinnit\\Settings::save( array(
			'guest_lists_enabled' => true,
			'sharing_enabled'     => true,
			'allowed_post_types'  => array( 'post', 'page' ),
			'auto_insert_button'  => false,
			'delete_on_uninstall' => false,
		) );
		$existing = get_posts( array( 's' => 'Pinnit E2E Item', 'fields' => 'ids', 'posts_per_page' => -1, 'post_status' => 'any' ) );
		foreach ( $existing as $old ) { wp_delete_post( $old, true ); }
		$admin = get_user_by( 'login', 'admin' );
		$owner = Pinnit\\Owner::from_user( $admin->ID );
		for ( $i = 1; $i <= 100; $i++ ) {
			$post_id = wp_insert_post( array(
				'post_type'   => 'post',
				'post_title'  => sprintf( 'Pinnit E2E Item %03d', $i ),
				'post_status' => 'publish',
			) );
			Pinnit\\Repository::add_item( $owner, $post_id );
		}
	`;
	fs.mkdirSync( path.join( process.cwd(), 'tests/e2e/tmp' ), { recursive: true } );
	fs.writeFileSync( 'tests/e2e/tmp/seed.php', `<?php ${ seed }` );
	execSync( 'cat tests/e2e/tmp/seed.php | pnpm exec wp-env run cli --env-cwd=wp-content/plugins/pinnit-repo wp eval-file -', {
		stdio: 'inherit',
	} );

	// Authenticated admin session for logged-in specs.
	fs.mkdirSync( AUTH_DIR, { recursive: true } );
	const browser = await chromium.launch();
	const context = await browser.newContext();
	const page = await context.newPage();

	await page.goto( `${ ADMIN_URL }/wp-login.php` );
	// The WP 7.2 login page runs password-field scripts that mutate the form
	// while Playwright fills it, so set the credentials without focus events.
	await page.evaluate( () => {
		document.getElementById( 'user_login' ).value = 'admin';
		document.getElementById( 'user_pass' ).value = 'password';
	} );
	await page.getByRole( 'button', { name: 'Log In' } ).click();
	await page.waitForURL( /wp-admin/ );

	await context.storageState( { path: STORAGE_STATE } );
	await browser.close();
}
