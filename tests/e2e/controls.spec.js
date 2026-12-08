/**
 * E2E: list controls — visible count line, Clear list, login-required button.
 *
 * Closes the Part A browser-coverage deferral (planning/04a-LEGACY-PARITY-CORE.md).
 *
 * @package
 */

import { execSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';

/**
 * Run PHP in the wp-env container (same pattern as global-setup).
 *
 * @param {string} code PHP statements without the opening tag.
 * @return {void}
 */
function wpEval( code ) {
	execSync(
		'pnpm exec wp-env run cli --env-cwd=wp-content/plugins/pinnit-repo wp eval-file -',
		{ input: `<?php ${ code }`, stdio: [ 'pipe', 'ignore', 'pipe' ] }
	);
}

test.describe( 'List controls', () => {
	// The fixture page renders the list for whoever owns it; the count-line
	// test needs the seeded admin list. Guest tests clear cookies first.
	test.use( { storageState: 'tests/e2e/.auth/admin.json' } );

	test( 'visible count line shows the total', async ( { page } ) => {
		await page.goto( PAGE_URL );

		await expect( page.locator( '.pinnit-list__count' ) ).toHaveText(
			'Total items: 100'
		);
	} );

	test( 'guest can clear the list and it stays empty', async ( {
		page,
		context,
	} ) => {
		await context.clearCookies();
		await page.goto( PAGE_URL );

		// Build a one-item guest list first; the list itself resolves on
		// the next request (the guest cookie is issued on first visit).
		await page.locator( '.pinnit-button' ).first().click();
		await page.reload();
		await expect(
			page.locator( '.pinnit-list__item' ).first()
		).toBeVisible( { timeout: 10_000 } );
		await expect( page.locator( '.pinnit-list__count' ) ).toHaveText(
			'Total items: 1'
		);

		// Clear it.
		await page.locator( '.pinnit-list__clear' ).click();
		await expect( page.locator( '.pinnit-list__empty' ) ).toHaveText(
			'Your wishlist is empty.'
		);

		// The cleared state survives a reload.
		await page.reload();
		await expect( page.locator( '.pinnit-list__empty' ) ).toHaveText(
			'Your wishlist is empty.'
		);
		await expect( page.locator( '.pinnit-list__clear' ) ).toHaveCount( 0 );
	} );

	test( 'logged-out viewer sees the disabled login-required button when guests are off', async ( {
		page,
		context,
	} ) => {
		wpEval(
			"$s = get_option( 'pinnit_settings' ); $s['guest_lists_enabled'] = false; update_option( 'pinnit_settings', $s );"
		);
		try {
			await context.clearCookies();
			await page.goto( PAGE_URL );

			const button = page.locator( '.pinnit-button.is-login-required' );
			await expect( button ).toBeDisabled();
			await expect( button ).toHaveText( 'Log in to use wishlists.' );
			// The disabled button never starts a REST write.
			await expect( button ).toHaveAttribute( 'disabled', '' );
		} finally {
			wpEval(
				"$s = get_option( 'pinnit_settings' ); $s['guest_lists_enabled'] = true; update_option( 'pinnit_settings', $s );"
			);
		}
	} );
} );
