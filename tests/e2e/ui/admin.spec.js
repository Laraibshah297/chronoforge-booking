// @ts-check
import { test, expect } from '@playwright/test';
import { book, paymentRow, payStripe, resultOf } from '../helpers.js';
import { watchErrors, loginAsAdmin } from './ui-helpers.js';

const TABS = ['dashboard', 'calendar', 'appointments', 'services', 'employees', 'events', 'customers', 'coupons', 'settings'];

test.describe('Admin dashboard (browser)', () => {
	test.beforeEach(async ({ page }) => {
		await loginAsAdmin(page);
	});

	test('every tab loads without errors', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		for (const tab of TABS) {
			const btn = app.locator(`[data-nav="${tab}"]`);
			if (!(await btn.count())) continue;
			await btn.click();
			await expect(app.locator(`[data-nav="${tab}"].is-active`)).toBeVisible();
			await expect(app.locator('.cf-admin-main')).not.toContainText('Error loading view');
			await expect(app.locator('.cf-admin-topbar h1, .cf-panel').first()).toBeVisible();
		}
		expect(errors).toEqual([]);
	});

	test('settings show gateway status, webhook URLs and test the connections', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		await app.locator('[data-nav="settings"]').click();

		const stripe = app.locator('#cf-gw-stripe');
		await expect(stripe).toContainText('Active');
		await expect(stripe).toContainText('webhooks/stripe');
		await expect(stripe).toContainText('checkout.session.completed');
		// Secrets are never sent back to the browser in full.
		await expect(app.locator('#cf-set-ssk')).toHaveValue(/^•+/);
		await expect(app.locator('#cf-gw-paypal')).toContainText('PAYMENT.CAPTURE.COMPLETED');

		const flash = app.locator('.cf-admin-flash');
		await stripe.locator('.cf-test-gw-btn').click();
		await expect(flash).toHaveText(/Connected to Stripe in TEST mode/);
		await app.locator('#cf-gw-paypal .cf-test-gw-btn').click();
		await expect(flash).toHaveText(/Connected to PayPal \(SANDBOX\)/);

		// Saving with masked secrets keeps the real keys working.
		await app.locator('#cf-save-settings-btn').click();
		await expect(flash).toHaveText('Settings saved.');
		await app.locator('#cf-gw-stripe .cf-test-gw-btn').click();
		await expect(flash).toHaveText(/Connected to Stripe/);

		// Invalid input is reported, not silently ignored.
		await app.locator('#cf-set-curr').fill('X1');
		await app.locator('#cf-save-settings-btn').click();
		await expect(app.locator('.cf-admin-flash-error')).toContainText('3-letter ISO code');
		expect(errors).toEqual([]);
	});

	test('refund a Stripe payment from the ledger', async ({ page }) => {
		const errors = watchErrors(page);
		const res = await book({ payment_method: 'stripe' });
		expect(res.status).toBe(200);
		const final = await payStripe(res.body.payment_session.checkout_url);
		expect(resultOf(final).result).toBe('paid');
		const pay = paymentRow(res.body.booking_code);

		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		await app.locator('[data-nav="coupons"]').click();
		page.once('dialog', (d) => d.accept('10'));
		await app.locator(`.cf-refund-btn[data-id="${pay.id}"]`).click();
		await expect(app.locator('.cf-admin-flash-success')).toContainText('Refunded');

		const after = paymentRow(res.body.booking_code);
		expect(after.refunded_amount).toBe(10);
		expect(after.status).toBe('partially_refunded');
		expect(errors).toEqual([]);
	});

	test('walk-in booking needs a client name and email', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		await app.locator('[data-nav="appointments"]').click();
		const btn = app.locator('#cf-adm-create-appt-btn');
		if (!(await btn.count())) {
			await app.locator('[data-nav="calendar"]').click();
		}
		await app.locator('#cf-adm-create-appt-btn').click();
		await expect(app.locator('.cf-admin-flash-error')).toContainText('client name and email');
		expect(errors).toEqual([]);
	});
});

test.describe('Admin setup screens (browser)', () => {
	test.beforeEach(async ({ page }) => {
		await loginAsAdmin(page);
	});

	test('staff schedule editor, time off and company holidays', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		const flash = app.locator('.cf-admin-flash');
		await app.locator('[data-nav="employees"]').click();

		await app.locator('.cf-edit-emp-btn').first().click();
		const editor = app.locator('#cf-emp-editor');
		await expect(editor).toBeVisible();
		await expect(editor.locator('tr[data-day]')).toHaveCount(7);
		await expect(editor.locator('.cf-ed-srv:checked').first()).toBeVisible();
		await editor.locator('#cf-ed-save').click();
		await expect(flash).toHaveText('Staff member saved.');

		// Staff time off far in the future so other tests are not affected.
		const ed = app.locator('#cf-emp-editor');
		const form = ed.locator('[data-dayoff-form]');
		await form.locator('[data-dayoff-from]').fill('2031-03-02');
		await form.locator('[data-dayoff-note]').fill('UI vacation');
		await ed.locator('.cf-add-dayoff-btn').click();
		await expect(flash).toHaveText('Days off saved.');
		const staffRow = app.locator('#cf-emp-editor tr', { hasText: 'UI vacation' });
		await expect(staffRow).toBeVisible();
		await staffRow.locator('.cf-del-dayoff-btn').click();
		await expect(flash).toHaveText('Removed.');
		await expect(app.locator('#cf-emp-editor tr', { hasText: 'UI vacation' })).toHaveCount(0);

		const hol = app.locator('#cf-company-holidays');
		await hol.locator('[data-dayoff-from]').fill('2031-12-25');
		await hol.locator('[data-dayoff-note]').fill('UI Christmas');
		await hol.locator('.cf-add-dayoff-btn').click();
		await expect(flash).toHaveText('Days off saved.');
		const holRow = app.locator('#cf-company-holidays tr', { hasText: 'UI Christmas' });
		await expect(holRow).toBeVisible();
		await holRow.locator('.cf-del-dayoff-btn').click();
		await expect(flash).toHaveText('Removed.');
		await expect(app.locator('#cf-company-holidays tr', { hasText: 'UI Christmas' })).toHaveCount(0);
		expect(errors).toEqual([]);
	});

	test('bank transfer and email template panels', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/wp-admin/admin.php?page=chronoforge');
		const app = page.locator('#chronoforge-admin-app');
		await app.locator('[data-nav="settings"]').click();

		await expect(app.locator('#cf-gw-bank')).toBeVisible();
		await expect(app.locator('#cf-set-ben')).not.toBeChecked();

		const tpl = app.locator('#cf-email-templates');
		await expect(tpl).toBeVisible();
		const subject = app.locator('#cf-tpl-subject');
		const first = await subject.inputValue();
		expect(first.length).toBeGreaterThan(0);
		await app.locator('#cf-tpl-pick').selectOption('customer_cancelled');
		await expect(subject).not.toHaveValue(first);
		await subject.fill('Changed');
		await app.locator('#cf-tpl-reset').click();
		await expect(subject).not.toHaveValue('Changed');
		expect(errors).toEqual([]);
	});
});
