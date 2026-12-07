/**
 * E2E: share link creation and the read-only shared view.
 *
 * @package
 */

import { expect, test } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';

test.use( { storageState: 'tests/e2e/.auth/admin.json' } );

test.describe( 'Shared wishlist', () => {
	test( 'share link opens a read-only view in a fresh context', async ( { page, browser } ) => {
		await page.goto( PAGE_URL );

		// Create the share link.
		await page.locator( '.pinnit-share__create' ).click();
		const shareInput = page.locator( '#pinnit-share-url' );
		await expect( shareInput ).toBeVisible( { timeout: 10_000 } );
		const shareUrl = await shareInput.inputValue();
		expect( shareUrl ).toMatch( /\?pinnit_share=[a-f0-9]{32}/ );

		// A fresh anonymous visitor sees a read-only list.
		const anonymous = await browser.newContext();
		const viewer = await anonymous.newPage();
		await viewer.goto( shareUrl );

		await expect( viewer.locator( '.pinnit-list__notice' ) ).toHaveText(
			'You are viewing a shared wishlist. It is read-only.'
		);
		await expect( viewer.locator( '.pinnit-list__item' ).first() ).toBeVisible();
		await expect( viewer.locator( '.pinnit-list__remove' ) ).toHaveCount( 0 );
		await expect( viewer.locator( '.pinnit-share' ) ).toHaveCount( 0 );

		await anonymous.close();

		// Revoking the link invalidates it.
		await page.locator( '.pinnit-share__revoke' ).click();
		await expect( page.locator( '.pinnit-share__create' ) ).toBeVisible( { timeout: 10_000 } );

		const revoked = await browser.newContext();
		const gone = await revoked.newPage();
		await gone.goto( shareUrl );
		await expect( gone.getByText( 'This wishlist link is not valid.' ) ).toBeVisible();
		await revoked.close();
	} );
} );
