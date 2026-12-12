// @ts-check
// Smoke test for the static Vercel demo (index.html + assets/js/cf-demo-mock.js). No WordPress needed.
import { test, expect } from '@playwright/test';
import { watchErrors } from '../ui/ui-helpers.js';

const DEMO = process.env.CF_DEMO_URL || 'http://127.0.0.1:4243/';

test.describe('Static demo page', () => {
	test('booking wizard completes against the in-browser mock', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto(DEMO);
		const wizard = page.locator('[data-cf-view="wizard"]');
		await wizard.locator('[data-select-service]').first().click();
		await wizard.locator('#cf-next-btn').click();
		await wizard.locator('#cf-next-btn').click();
		// Pick the first open day with slots.
		const days = wizard.locator('[data-pick-date]');
		for (let i = 0; i < (await days.count()); i++) {
			await days.nth(i).click();
			if (await wizard.locator('[data-slot-time]').first().isVisible().catch(() => false)) break;
		}
		await wizard.locator('[data-slot-time]').first().click();
		await wizard.locator('#cf-next-btn').click();
		await wizard.locator('#cf-cust-fname').fill('Demo');
		await wizard.locator('#cf-cust-email').fill('demo@example.com');
		const fields = wizard.locator('input.cf-custom-field-input');
		for (let i = 0; i < (await fields.count()); i++) await fields.nth(i).fill('Demo');
		await wizard.locator('[data-gateway="stripe"]').click();
		await wizard.locator('#cf-submit-booking-btn').click();
		await expect(wizard.locator('[data-booking-status]')).toHaveAttribute('data-booking-status', 'confirmed');
		expect(errors).toEqual([]);
	});

	test('customer portal finds the seeded demo booking', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto(DEMO);
		await page.locator('[data-pane="pane-portal"]').click();
		const portal = page.locator('[data-cf-view="customer_portal"]');
		await portal.locator('#cf-p-email').fill('sophia.lin@example.com');
		await portal.locator('#cf-p-code').fill('CF-100243');
		await portal.locator('#cf-p-lookup-btn').click();
		await expect(portal.locator('[data-appt="CF-100243"]')).toBeVisible();
		expect(errors).toEqual([]);
	});

	test('admin demo tabs render, including the new settings and ledger', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto(DEMO);
		await page.locator('[data-pane="pane-admin"]').click();
		const app = page.locator('#chronoforge-admin-app');
		for (const tab of ['dashboard', 'calendar', 'appointments', 'services', 'employees', 'events', 'customers', 'coupons', 'settings']) {
			await app.locator(`[data-nav="${tab}"]`).click();
			await expect(app.locator(`[data-nav="${tab}"].is-active`)).toBeVisible();
			await expect(app.locator('.cf-admin-main')).not.toContainText('Error loading view');
		}
		await expect(app.locator('#cf-gw-stripe')).toContainText('webhooks/stripe');
		expect(errors).toEqual([]);
	});
});
