// @ts-check
import { defineConfig } from '@playwright/test';

/**
 * ChronoForge end-to-end tests.
 *
 * Requirements (see docs/TESTING_AND_DEBUGGING.md):
 *  - a throwaway WordPress site with the plugin active at CF_BASE_URL (default http://localhost:8080)
 *  - tests/e2e/mu-plugin/cf-fake-gateways.php copied into wp-content/mu-plugins
 *  - an administrator application password in CF_ADMIN_USER / CF_ADMIN_APP_PASSWORD
 *  - WP-CLI on PATH (or CF_WP_CLI) for a few direct database checks
 *
 * The fake Stripe/PayPal server is started automatically.
 */
export default defineConfig({
	testDir: '.',
	testMatch: ['api/**/*.spec.js', 'ui/**/*.spec.js', 'demo/**/*.spec.js'],
	// Tests share one WordPress database, so run them one at a time.
	workers: 1,
	fullyParallel: false,
	timeout: 60_000,
	expect: { timeout: 10_000 },
	reporter: [['list']],
	globalSetup: './global-setup.js',
	use: {
		baseURL: process.env.CF_BASE_URL || 'http://localhost:8080',
		trace: 'off',
		screenshot: 'only-on-failure',
	},
	webServer: [
		{
			command: 'node fake-gateways.mjs 4242',
			url: 'http://127.0.0.1:4242/__state',
			reuseExistingServer: true,
			timeout: 10_000,
		},
		{
			// Static Vercel demo page for demo/*.spec.js.
			command: 'node static-server.mjs 4243',
			url: 'http://127.0.0.1:4243/index.html',
			reuseExistingServer: true,
			timeout: 10_000,
		},
	],
});
