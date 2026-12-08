/**
 * Playwright configuration for Pinnit end-to-end tests.
 *
 * Runs against the wp-env development site (WordPress 6.6, PHP 8.3).
 * Start the environment with `pnpm env:start` before running.
 *
 * @package
 */

import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: 'tests/e2e',
	timeout: 60_000,
	retries: 0,
	// One worker: specs share WordPress state (settings toggles, seeded lists).
	workers: 1,
	reporter: [ [ 'list' ] ],
	use: {
		baseURL: 'http://localhost:8888',
		trace: 'retain-on-failure',
	},
	globalSetup: 'tests/e2e/global-setup.mjs',
	projects: [
		{
			name: 'chromium',
			use: {
				browserName: 'chromium',
			},
		},
	],
} );
