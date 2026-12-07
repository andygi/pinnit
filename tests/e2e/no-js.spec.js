/**
 * E2E: without JavaScript the server-rendered fallback stays useful.
 *
 * @package
 */

import { expect, test } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';

test.use( { storageState: 'tests/e2e/.auth/admin.json', javaScriptEnabled: false } );

test.describe( 'No-JavaScript fallback', () => {
	test( 'list renders server-side items without JS', async ( { page } ) => {
		await page.goto( PAGE_URL );

		const fallback = page.locator( 'ul.pinnit-list-fallback' );
		await expect( fallback ).toBeVisible();
		await expect( fallback.locator( 'li' ) ).toHaveCount( 20 );

		// First page shows the newest pinned item; a "more" notice follows.
		await expect( page.locator( '.pinnit-list-fallback__more' ) ).toHaveText(
			'80 more items on later pages.'
		);

		// The button fallback reflects the page's own (unpinned) state.
		await expect( page.locator( '.pinnit-button-fallback' ) ).toHaveAttribute(
			'aria-pressed',
			'false'
		);
	} );
} );
