/**
 * Vitest configuration for Pinnit JS tests.
 */

import { defineConfig } from 'vitest/config';

export default defineConfig( {
	test: {
		environment: 'jsdom',
		globals: true,
		include: [ 'tests/js/**/*.test.{js,jsx}' ],
	},
} );
