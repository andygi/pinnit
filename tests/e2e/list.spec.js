/**
 * E2E: the logged-in list with pagination over 100 pinned items.
 *
 * @package
 */

import { expect, test } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';

test.use( { storageState: 'tests/e2e/.auth/admin.json' } );

test.describe( 'Logged-in wishlist', () => {
	test( 'list paginates 100 pinned items 20 per page', async ( { page } ) => {
		await page.goto( PAGE_URL );

		await expect( page.locator( '.pinnit-list__item' ) ).toHaveCount( 20 );
		await expect( page.locator( '.pinnit-list__page-status' ) ).toHaveText(
			'Page 1 of 5'
		);

		const firstOnPage1 = await page
			.locator( '.pinnit-list__item a' )
			.first()
			.textContent();

		await page.locator( '.pinnit-list__page-next' ).click();
		await expect( page.locator( '.pinnit-list__page-status' ) ).toHaveText(
			'Page 2 of 5'
		);
		await expect( page.locator( '.pinnit-list__item' ) ).toHaveCount( 20 );

		const firstOnPage2 = await page
			.locator( '.pinnit-list__item a' )
			.first()
			.textContent();
		expect( firstOnPage2 ).not.toBe( firstOnPage1 );
	} );
} );
