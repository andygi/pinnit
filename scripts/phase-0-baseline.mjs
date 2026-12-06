import { spawnSync } from 'node:child_process';
import { chromium } from '@playwright/test';

const root = process.cwd();

function run(command, args, options = {}) {
	const result = spawnSync(command, args, {
		cwd: root,
		encoding: 'utf8',
		...options,
	});

	if (result.error) {
		throw result.error;
	}

	if (result.status !== 0) {
		throw new Error(`${command} ${args.join(' ')} failed:\n${result.stderr || result.stdout}`);
	}

	return (result.stdout || '').trim();
}

function wp(...args) {
	return run('pnpm', ['exec', 'wp-env', 'run', 'cli', 'wp', ...args]);
}

function seedSyntheticData() {
	const php = String.raw`
global $wpdb;
$table = $wpdb->prefix . 'gd_mylist';
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
	throw new RuntimeException( 'GD Mylist is not active. Create the local wp-env override with GD Mylist in its plugins list.' );
}
update_option( 'gd_mylist_settings', array(
	'is_anonymous_allowed' => 'true',
	'is_add_btn' => 'true',
	'is_fontawesome' => 'true',
	'fontawesome_btn_add' => 'far fa-heart',
	'fontawesome_btn_remove' => 'fas fa-heart',
	'fontawesome_loading' => 'fas fa-spinner fa-pulse',
) );
$ids = array();
for ( $i = 1; $i <= 100; $i++ ) {
	$title = 'Pinnit Baseline Item ' . $i;
	$id = $wpdb->get_var( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'post' AND post_status = 'publish' LIMIT 1",
		$title
	) );
	if ( ! $id ) {
		$id = wp_insert_post( array(
			'post_title' => $title,
			'post_type' => 'post',
			'post_status' => 'publish',
			'post_author' => 1,
			'post_content' => 'Synthetic Phase 0 benchmark fixture.',
		) );
	}
	$ids[] = (int) $id;
}
$owners = array( '900000000000001', '900000000000002', '900000000000003', '1' );
foreach ( $owners as $owner ) {
	foreach ( $ids as $id ) {
		$wpdb->delete( $table, array( 'item_id' => (string) $id, 'user_id' => $owner ) );
	}
}
foreach ( $ids as $id ) {
	$wpdb->insert( $table, array( 'item_id' => (string) $id, 'user_id' => '900000000000001' ) );
}
$wpdb->insert( $table, array( 'item_id' => (string) $ids[0], 'user_id' => '900000000000002' ) );
$wpdb->insert( $table, array( 'item_id' => (string) $ids[0], 'user_id' => '1' ) );
$page = get_page_by_path( 'pinnit-legacy-baseline', OBJECT, 'page' );
$page_data = array(
	'post_title' => 'Pinnit Legacy Baseline',
	'post_name' => 'pinnit-legacy-baseline',
	'post_type' => 'page',
	'post_status' => 'publish',
	'post_content' => '[show_gd_mylist_btn item_id="' . $ids[0] . '"] [show_gd_mylist_list share_list="no" show_count="yes"]',
);
if ( $page ) {
	$page_data['ID'] = $page->ID;
	$page_id = wp_update_post( $page_data, true );
} else {
	$page_id = wp_insert_post( $page_data, true );
}
if ( is_wp_error( $page_id ) ) {
	throw new RuntimeException( $page_id->get_error_message() );
}
echo wp_json_encode( array( 'page_id' => $page_id, 'synthetic_posts' => count( $ids ), 'small_list_items' => 1, 'large_list_items' => count( $ids ) ) );
`;
	return wp('eval', php);
}

function getBaseUrl() {
	const status = JSON.parse(run('pnpm', ['exec', 'wp-env', 'status', '--json']));
	if (status.status !== 'running') {
		throw new Error('wp-env is not running. Start it with `pnpm env:start`.');
	}
	const url = new URL(status.urls.development);
	url.port = status.ports.development;
	return url.origin;
}

async function observePage(browser, baseUrl, path, { cookie, itemCount, login = false } = {}) {
	let context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
	if (cookie) {
		await context.addCookies([{ name: 'gb_mylist_guest', value: cookie, url: baseUrl }]);
	}
	let page = await context.newPage();
	if (login) {
		await page.goto(`${baseUrl}/wp-login.php`);
		await page.locator('#user_login').fill(process.env.WP_ENV_ADMIN_USER || 'admin');
		await page.locator('#user_pass').fill(process.env.WP_ENV_ADMIN_PASSWORD || 'password');
		await page.locator('#wp-submit').click();
		await page.waitForURL('**/wp-admin/');
		const storageState = await context.storageState();
		await context.close();
		context = await browser.newContext({ viewport: { width: 1280, height: 900 }, storageState });
		page = await context.newPage();
	}
	const pendingResponses = [];
	page.on('response', (response) => {
		if (new URL(response.url()).origin !== baseUrl) {
			return;
		}
		pendingResponses.push(response.body().then((body) => ({
			type: response.request().resourceType(),
			path: new URL(response.url()).pathname,
			bytes: body.byteLength,
			status: response.status(),
			queryCount: response.headers()['x-pinnit-query-count'] || null,
		})).catch(() => null));
	});
	const started = performance.now();
	const response = await page.goto(`${baseUrl}${path}`, { waitUntil: 'load' });
	await page.waitForLoadState('networkidle');
	if (Number.isInteger(itemCount)) {
		await page.waitForFunction((expected) => document.querySelectorAll('.gd-mylist-box').length === expected, itemCount);
	}
	const browserTiming = await page.evaluate(() => {
		const navigation = performance.getEntriesByType('navigation')[0];
		const resources = performance.getEntriesByType('resource');
		const resourceTransferBytes = resources.reduce((sum, item) => sum + item.transferSize, 0);
		return {
			domContentLoadedMs: Math.round(navigation.domContentLoadedEventEnd),
			loadEventMs: Math.round(navigation.loadEventEnd),
			navigationTransferBytes: navigation.transferSize,
			resourceTransferBytes,
			totalTransferBytes: navigation.transferSize + resourceTransferBytes,
			resourceEntries: resources.length,
		};
	});
	const responses = (await Promise.all(pendingResponses)).filter(Boolean);
	const resourceTypes = {};
	const bodyBytesByType = {};
	for (const item of responses) {
		resourceTypes[item.type] = (resourceTypes[item.type] || 0) + 1;
		bodyBytesByType[item.type] = (bodyBytesByType[item.type] || 0) + item.bytes;
	}
	const result = {
		status: response.status(),
		responseBytes: responses.find((item) => item.type === 'document')?.bytes ?? null,
		browserResponseBytes: responses.reduce((sum, item) => sum + item.bytes, 0),
		browserResponses: responses.length,
		resourceTypes,
		bodyBytesByType,
		largestResources: [...responses].sort((a, b) => b.bytes - a.bytes).slice(0, 5).map(({ path, type, bytes }) => ({ path, type, bytes })),
		queryCount: response.headers()['x-pinnit-query-count'] || null,
		browserTiming,
		elapsedMs: Math.round(performance.now() - started),
		listItems: await page.locator('.gd-mylist-box').count(),
	};
	await context.close();
	return result;
}

async function observeGuestMutations(browser, baseUrl) {
	const context = await browser.newContext();
	await context.addCookies([{ name: 'gb_mylist_guest', value: '900000000000003', url: baseUrl }]);
	const page = await context.newPage();
	const ajaxResponses = [];
	page.on('response', (response) => {
		if (response.url().endsWith('/wp-admin/admin-ajax.php')) {
			ajaxResponses.push((async () => ({
				status: response.status(),
				queryCount: response.headers()['x-pinnit-query-count'] || null,
				body: await response.text(),
			}))());
		}
	});
	await page.goto(`${baseUrl}/pinnit-legacy-baseline/`, { waitUntil: 'networkidle' });
	await page.locator('.js-gd-add-mylist').first().click();
	await page.locator('.js-gd-remove-mylist').first().waitFor();
	await page.locator('.js-gd-remove-mylist').first().click();
	await page.locator('.js-gd-add-mylist').first().waitFor();
	const result = await Promise.all(ajaxResponses);
	await context.close();
	return result;
}

function median(values) {
	const ordered = [...values].sort((a, b) => a - b);
	return ordered[Math.floor(ordered.length / 2)];
}

function range(values) {
	return { min: Math.min(...values), max: Math.max(...values) };
}

function summarizeRuns(runs) {
	return {
		samples: runs.length,
		httpStatuses: [...new Set(runs.map((run) => run.status))],
		htmlBytes: [...new Set(runs.map((run) => run.responseBytes))],
		queryCounts: [...new Set(runs.map((run) => run.queryCount))],
		browserTransferredBytes: range(runs.map((run) => run.browserTiming.totalTransferBytes)),
		browserResponseBodyBytes: range(runs.map((run) => run.browserResponseBytes)),
		browserResponses: range(runs.map((run) => run.browserResponses)),
		domContentLoadedMedianMs: median(runs.map((run) => run.browserTiming.domContentLoadedMs)),
		loadEventMedianMs: median(runs.map((run) => run.browserTiming.loadEventMs)),
		fullLoadMedianMs: median(runs.map((run) => run.elapsedMs)),
		resourceTypes: runs[0].resourceTypes,
		largestResources: runs[0].largestResources,
	};
}

function summarizeSingle(run) {
	return {
		httpStatus: run.status,
		htmlBytes: run.responseBytes,
		queryCount: run.queryCount,
		browserTransferredBytes: run.browserTiming.totalTransferBytes,
		browserResponseBodyBytes: run.browserResponseBytes,
		browserResponses: run.browserResponses,
		loadEventMs: run.browserTiming.loadEventMs,
		fullLoadMs: run.elapsedMs,
		resourceTypes: run.resourceTypes,
	};
}

console.log('Starting isolated wp-env and preparing synthetic GD Mylist fixtures…');
run('pnpm', ['env:start'], { stdio: 'inherit' });
console.log('Seed result:', seedSyntheticData());
const baseUrl = getBaseUrl();
const browser = await chromium.launch({ headless: true });
const scenarios = {};

for (const [label, cookie, count] of [
	['guestSmall', '900000000000002', 1],
	['guestLarge', '900000000000001', 100],
]) {
	scenarios[label] = [];
	for (let runNumber = 0; runNumber < 5; runNumber++) {
		scenarios[label].push(await observePage(browser, baseUrl, '/pinnit-legacy-baseline/', { cookie, itemCount: count }));
	}
}

scenarios.guestAddRemove = await observeGuestMutations(browser, baseUrl);
scenarios.authenticatedList = await observePage(browser, baseUrl, '/pinnit-legacy-baseline/', { login: true, itemCount: 1 });
scenarios.automaticButtonPost = await observePage(browser, baseUrl, '/hello-world/', { login: true });
scenarios.adminSettings = await observePage(browser, baseUrl, '/wp-admin/options-general.php?page=gdmylist_fields', { login: true });

await browser.close();
console.log(JSON.stringify({
	baseUrl,
	fixture: { posts: 100, guestListSizes: [1, 100], browserRunsPerSize: 5 },
	guestSmall: summarizeRuns(scenarios.guestSmall),
	guestLarge: summarizeRuns(scenarios.guestLarge),
	guestAddRemove: scenarios.guestAddRemove,
	authenticatedList: summarizeSingle(scenarios.authenticatedList),
	automaticButtonPost: summarizeSingle(scenarios.automaticButtonPost),
	adminSettings: summarizeSingle(scenarios.adminSettings),
}, null, 2));
