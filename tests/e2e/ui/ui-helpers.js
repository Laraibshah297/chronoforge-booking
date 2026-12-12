/**
 * Browser helpers for the UI specs.
 */
import { expect } from '@playwright/test';

export const PAGES = {
	book: '/?page_id=5',
	events: '/?page_id=6',
	manage: '/?page_id=7',
	staff: '/?page_id=8',
	services: '/?page_id=9',
};

/**
 * Collect uncaught page errors and console errors so a test can assert the page ran cleanly.
 * Network 404s for favicons and similar are ignored.
 */
export function watchErrors(page) {
	const errors = [];
	page.on('pageerror', (err) => errors.push('pageerror: ' + err.message));
	page.on('console', (msg) => {
		if (msg.type() !== 'error') return;
		const text = msg.text();
		if (/favicon|Failed to load resource/i.test(text)) return;
		errors.push('console: ' + text);
	});
	return errors;
}

/** Walk the booking wizard up to the details step with the first free slot of a service. */
export async function wizardToDetails(page, { serviceId = 1 } = {}) {
	await page.goto(PAGES.book);
	await page.locator(`[data-select-service="${serviceId}"]`).click();
	await page.locator('#cf-next-btn').click(); // → extras
	await page.locator('#cf-next-btn').click(); // → date & time

	// Find a day with slots (the calendar may open on a day that is already full or past).
	await page.waitForLoadState('networkidle');
	const isSlots = (r) => /slots/.test(decodeURIComponent(r.url()));
	for (let attempt = 0; attempt < 40; attempt++) {
		const slot = page.locator('[data-slot-time]').first();
		if (await slot.isVisible().catch(() => false)) {
			await slot.click();
			break;
		}
		const selected = (await page.locator('.cf-cal-day.is-selected').evaluateAll((els) => els.map((e) => e.dataset.pickDate)))[0] || null;
		const days = await page.locator('[data-pick-date]').evaluateAll((els) => els.map((e) => e.dataset.pickDate));
		const next = days.find((d) => !selected || d > selected);
		if (next) {
			await Promise.all([page.waitForResponse(isSlots), page.locator(`[data-pick-date="${next}"]`).click()]);
		} else {
			await page.locator('#cf-cal-next').click();
			const first = await page.locator('[data-pick-date]').first().getAttribute('data-pick-date');
			await Promise.all([page.waitForResponse(isSlots), page.locator(`[data-pick-date="${first}"]`).click()]);
		}
		await page.waitForTimeout(100);
	}
	await expect(page.locator('[data-slot-time].is-selected')).toHaveCount(1);
	await page.locator('#cf-next-btn').click(); // → details
	await expect(page.locator('#cf-cust-email')).toBeVisible();
}

export async function fillCustomer(page, email) {
	await page.locator('#cf-cust-fname').fill('Uma');
	await page.locator('#cf-cust-lname').fill('Interface');
	await page.locator('#cf-cust-email').fill(email);
	await page.locator('#cf-cust-phone').fill('+1 555 0199');
	const fields = page.locator('input.cf-custom-field-input');
	for (let i = 0; i < (await fields.count()); i++) {
		await fields.nth(i).fill('Browser test');
	}
	const selects = page.locator('select.cf-custom-field-input');
	for (let i = 0; i < (await selects.count()); i++) {
		const options = await selects.nth(i).locator('option').evaluateAll((os) => os.map((o) => o.value).filter(Boolean));
		if (options.length) await selects.nth(i).selectOption(options[0]);
	}
}

export async function loginAsAdmin(page) {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill(process.env.CF_ADMIN_USER || 'admin');
	await page.locator('#user_pass').fill(process.env.CF_ADMIN_PASSWORD || 'admin');
	await page.locator('#wp-submit').click();
	await page.waitForURL(/wp-admin/);
}
