/**
 * E2E: button appearance — pin icon, custom labels, and shared classes on
 * every Pinnit button (planning/05b-BUTTON-CUSTOMIZATION.md).
 *
 * @package
 */

import { execSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

const ADMIN_URL = '/wp-admin/options-general.php?page=pinnit';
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

test.describe( 'Button appearance', () => {
	test.use( { storageState: 'tests/e2e/.auth/admin.json' } );

	test( 'pin icon and custom labels reach the React button and the no-JS fallback', async ( {
		page,
		browser,
	} ) => {
		await page.goto( ADMIN_URL );

		// The label fields live in a collapsed accordion.
		await page
			.getByRole( 'button', { name: 'Custom button labels (optional)' } )
			.click();
		await page.getByLabel( 'Button icon' ).selectOption( 'pin' );
		await page
			.getByLabel( '“Add to wishlist” label' )
			.fill( 'Save for later' );
		await page
			.getByLabel( '“Clear list” label' )
			.fill( 'Empty my list' );
		await page.getByRole( 'button', { name: 'Save changes' } ).click();
		await expect(
			page
				.locator( '#pinnit-settings-root' )
				.getByText( 'Settings saved.' )
		).toBeVisible();

		try {
			// React path: the pin icon renders and the custom label shows.
			await page.goto( PAGE_URL );
			const button = page.locator( '.pinnit-button' ).first();
			await expect( button ).toHaveText( /Save for later/ );
			await expect(
				button.locator( 'svg.pinnit-button__icon' )
			).toHaveAttribute( 'viewBox', '0 0 640 640' );

			// The list picked up the custom clear-list label too.
			await expect(
				page.locator( '.pinnit-list__clear' )
			).toHaveText( 'Empty my list' );

			// No-JavaScript path: the server fallback uses both.
			const context = await browser.newContext( {
				javaScriptEnabled: false,
			} );
			const noJsPage = await context.newPage();
			try {
				await noJsPage.goto( PAGE_URL );
				await expect(
					noJsPage.locator( '.pinnit-button-fallback' ).first()
				).toHaveText( /Save for later/ );
				await expect(
					noJsPage
						.locator( '.pinnit-button-fallback svg.pinnit-button__icon' )
						.first()
				).toHaveAttribute( 'viewBox', '0 0 640 640' );
			} finally {
				await context.close();
			}
		} finally {
			wpEval(
				"$s = get_option( 'pinnit_settings' ); $s['button_icon'] = 'heart'; $s['button_labels'] = array(); update_option( 'pinnit_settings', $s );"
			);
		}
	} );

	test( 'shared classes land on list buttons, not only the pin button', async ( {
		page,
	} ) => {
		wpEval(
			"$s = get_option( 'pinnit_settings' ); $s['button_css_classes'] = 'theme-cta'; update_option( 'pinnit_settings', $s );"
		);
		try {
			await page.goto( PAGE_URL );

			const clear = page.locator( '.pinnit-list__clear' );
			await expect( clear ).toHaveClass( /theme-cta/ );

			const pin = page.locator( '.pinnit-button' ).first();
			await expect( pin ).toHaveClass( /theme-cta/ );
		} finally {
			wpEval(
				"$s = get_option( 'pinnit_settings' ); $s['button_css_classes'] = ''; update_option( 'pinnit_settings', $s );"
			);
		}
	} );
} );
