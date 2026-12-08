/**
 * E2E: admin settings — the button CSS class setting end to end and a
 * keyboard-only save flow (Phase 5, planning/05-ADMIN-AND-GUIDES.md).
 *
 * @package
 */

import { execSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

const ADMIN_URL = '/wp-admin/options-general.php?page=pinnit';
const PAGE_URL = '/pinnit-e2e/';
const FIELD_LABEL = 'Button CSS classes (optional)';

/**
 * Run PHP in the wp-env container to set the button class setting.
 *
 * @param {string} value Value to store.
 * @return {void}
 */
function setButtonClasses( value ) {
	execSync(
		'pnpm exec wp-env run cli --env-cwd=wp-content/plugins/pinnit-repo wp eval-file -',
		{
			input: `<?php $s = get_option( 'pinnit_settings' ); $s['button_css_classes'] = '${ value }'; update_option( 'pinnit_settings', $s );`,
			stdio: [ 'pipe', 'ignore', 'pipe' ],
		}
	);
}

test.describe( 'Admin settings', () => {
	// Admin session for the settings-screen tests; the no-JS test below
	// builds its own fresh context.
	test.use( { storageState: 'tests/e2e/.auth/admin.json' } );

	test( 'site owner adds theme classes and they reach the frontend button', async ( {
		page,
	} ) => {
		await page.goto( ADMIN_URL );

		const field = page.getByLabel( FIELD_LABEL );
		await expect( field ).toBeVisible();
		await field.fill( 'theme-cta' );

		await page.getByRole( 'button', { name: 'Save changes' } ).click();
		await expect(
			page
				.locator( '#pinnit-settings-root' )
				.getByText( 'Settings saved.' )
		).toBeVisible();

		await page.goto( PAGE_URL );
		const button = page.locator( '.pinnit-button' ).first();
		await expect( button ).toHaveClass( /theme-cta/ );
		await expect( button ).toHaveClass( /pinnit-button/ );
		await expect( button ).toHaveClass( /wp-element-button/ );
	} );

	test( 'the settings form is keyboard operable from the class field to save', async ( {
		page,
	} ) => {
		await page.goto( ADMIN_URL );

		// Make a change first: Save stays disabled (and out of the tab
		// order) until the form is dirty.
		await page.getByLabel( FIELD_LABEL ).fill( 'keyboard-check' );

		// Walk forward with Tab until the Save button has focus.
		const save = page.getByRole( 'button', { name: 'Save changes' } );
		let reached = await save.evaluate(
			( el ) => el === document.activeElement
		);
		for ( let i = 0; ! reached && i < 10; i++ ) {
			await page.keyboard.press( 'Tab' );
			reached = await save.evaluate(
				( el ) => el === document.activeElement
			);
		}
		expect( reached, 'Save is reachable by keyboard' ).toBe( true );

		// Submit from the keyboard alone.
		await page.keyboard.press( 'Enter' );
		await expect(
			page
				.locator( '#pinnit-settings-root' )
				.getByText( 'Settings saved.' )
		).toBeVisible();
	} );

	test( 'classes appear on the no-JavaScript server fallback too', async ( {
		browser,
	} ) => {
		// Set the value directly; this test runs without JavaScript and
		// without an admin session, like a first-time visitor.
		setButtonClasses( 'theme-cta' );

		const context = await browser.newContext( {
			javaScriptEnabled: false,
		} );
		const page = await context.newPage();

		try {
			await page.goto( PAGE_URL );
			await expect(
				page.locator( '.pinnit-button-fallback' ).first()
			).toHaveClass( /theme-cta/ );
			await expect(
				page.locator( '.pinnit-button-fallback' ).first()
			).toHaveClass( /pinnit-button-fallback wp-element-button/ );
		} finally {
			await context.close();
			setButtonClasses( '' );
		}
	} );
} );
