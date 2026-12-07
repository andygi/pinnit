/**
 * Performance measurement: Pinnit page load vs Phase 0 legacy baseline.
 *
 * Run manually: `node tests/e2e/perf-measure.mjs` (wp-env must be running).
 * Not part of the automated suite; produces numbers for the planning notes.
 *
 * @package
 */

import { chromium } from '@playwright/test';

const PAGE_URL = '/pinnit-e2e/';
const BASE = 'http://localhost:8888';

/**
 * Load a page in a context and return the query count header and
 * approximate transfer size (response bodies).
 *
 * @param {Object}  browser          Playwright browser.
 * @param {Object}  options          Options.
 * @param {string}  options.storage  Storage state file or undefined.
 * @param {boolean} options.javaScript Whether to enable JS.
 * @param {string}  options.url     URL to load.
 * @param {number}  options.settles  ms to wait for settle.
 * @return {Promise<{queries: number|null, bytes: number, requests: number}>}
 */
async function measure( browser, { storage, javaScript = true, url = PAGE_URL, settles = 2500 } ) {
	const context = await browser.newContext( {
		storageState: storage,
		javaScriptEnabled: javaScript,
	} );
	const page = await context.newPage();

	let bytes = 0;
	let requests = 0;
	page.on( 'response', async ( response ) => {
		requests++;
		try {
			const body = await response.body();
			bytes += body.length;
		} catch {
			// Bodies of some responses (204, redirects) are unavailable.
		}
	} );

	const response = await page.goto( `${ BASE }${ url }` );
	await page.waitForTimeout( settles );

	const queries = response ? response.headers()[ 'x-pinnit-query-count' ] : null;

	await context.close();
	return { queries: queries === undefined ? null : Number( queries ), bytes, requests };
}

/**
 * Measure the guest one-item state by pinning the page as a guest.
 *
 * @param {Object} browser Playwright browser.
 * @return {Promise<{queries: number|null, bytes: number, requests: number}>}
 */
async function measureGuestWithOneItem( browser ) {
	const context = await browser.newContext();
	const page = await context.newPage();
	await page.goto( `${ BASE }${ PAGE_URL }` );
	await page.locator( '.pinnit-button' ).first().click();
	await page.waitForTimeout( 1500 );
	await context.close();
	return measure( browser, { javaScript: true } );
}

const browser = await chromium.launch();

const results = {
	'guest, 0 pinned items (JS on)': await measure( browser, {} ),
	'guest, 1 pinned item (JS on)': await measureGuestWithOneItem( browser ),
	'admin, 100 pinned items (JS on)': await measure( browser, {
		storage: 'tests/e2e/.auth/admin.json',
	} ),
	'admin, 100 pinned items (no JS)': await measure( browser, {
		storage: 'tests/e2e/.auth/admin.json',
		javaScript: false,
	} ),
};

await browser.close();

console.log( 'Pinnit measurements (shortcode page: button + list, per_page 20)' );
console.log( 'state'.padEnd( 38 ), 'queries'.padEnd( 9 ), 'transfer'.padEnd( 12 ), 'requests' );
for ( const [ name, r ] of Object.entries( results ) ) {
	console.log(
		name.padEnd( 38 ),
		String( r.queries ?? 'n/a' ).padEnd( 9 ),
		`${ ( r.bytes / 1024 ).toFixed( 0 ) } KB`.padEnd( 12 ),
		r.requests
	);
}
console.log( '' );
console.log( 'Phase 0 legacy baseline (planning/00-DISCOVERY-RESULTS.md):' );
console.log( '  guest list, 1 item:   23 queries / 642 KB' );
console.log( '  guest list, 100 items: 221 queries / 644 KB' );
console.log( '  authenticated list:    33 queries / 690 KB' );
