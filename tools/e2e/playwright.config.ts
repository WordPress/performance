/**
 * External dependencies
 */
import { defineConfig } from '@playwright/test';

/**
 * WordPress dependencies
 */
// @ts-ignore -- No declaration file for this module.
import baseConfig from '@wordpress/scripts/config/playwright.config.js';

const config = defineConfig( {
	...baseConfig,
	webServer: {
		...baseConfig.webServer,
		// Start the tests environment rather than the development one.
		command: 'npm run wp-env-test start',
	},
	projects: [
		{
			name: 'auto-sizes',
			testDir: '../../plugins/auto-sizes/tests/e2e/specs',
		},
		{
			name: 'webp-uploads',
			testDir: '../../plugins/webp-uploads/tests/e2e/specs',
		},
	],
} );

export default config;
