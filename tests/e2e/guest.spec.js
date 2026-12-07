/**
 * E2E: the guest pin/unpin journey with cookie identity persistence.
 *
 * @package
 */

import { expect, test } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';

test.describe( 'Guest wishlist journey', () => {
	test( 'guest can pin, survives reload, and unpin', async ( { page, context } ) => {
		await context.clearCookies();
		await page.goto( PAGE_URL );

		const button = page.locator( '.pinnit-button' ).first();
		await expect( button ).toHaveAttribute( 'aria-pressed', 'false' );

		// Pin.
		await button.click();
		await expect( button ).toHaveAttribute( 'aria-pressed', 'true', { timeout: 10_000 } );

		// Identity and state survive a reload.
		await page.reload();
		const reloaded = page.locator( '.pinnit-button' ).first();
		await expect( reloaded ).toHaveAttribute( 'aria-pressed', 'true' );

		// The pinned item shows up in the list.
		await expect( page.locator( '.pinnit-list__item' ).first() ).toBeVisible();

		// Unpin.
		await reloaded.click();
		await expect( reloaded ).toHaveAttribute( 'aria-pressed', 'false', { timeout: 10_000 } );
	} );
} );
