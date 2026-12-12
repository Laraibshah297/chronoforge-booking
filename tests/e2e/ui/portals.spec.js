// @ts-check
import { test, expect } from '@playwright/test';
import { api, get, post, book, bookingRow, sql, uniqueEmail, findSlot } from '../helpers.js';
import { watchErrors, PAGES } from './ui-helpers.js';

test.describe('Events page (browser)', () => {
	test('buying tickets with Stripe confirms the seats', async ({ page }) => {
		const errors = watchErrors(page);
		// Earlier runs leave test events behind; the page lists six by default, so clear them out.
		for (const old of (await get('/admin/events', { admin: true })).body.events) {
			if (/^(UI Ticket Test|E2E )/.test(old.title)) {
				expect((await api('DELETE', `/admin/events?id=${old.id}`, undefined, { admin: true })).status).toBe(200);
			}
		}
		const date = new Date(Date.now() + 20 * 86400000).toISOString().slice(0, 10);
		const created = await post('/admin/events', {
			title: 'UI Ticket Test ' + Date.now(),
			event_date: date,
			start_time: '15:00:00',
			end_time: '16:00:00',
			price: 25,
			max_capacity: 5,
		}, { admin: true });
		expect(created.status).toBe(200);
		const events = (await get('/admin/events', { admin: true })).body.events;
		const ev = events.find((e) => e.event_date === date && Number(e.price) === 25 && Number(e.booked_count) === 0);
		expect(ev).toBeTruthy();

		await page.goto(PAGES.events);
		await page.locator(`[data-open-ev="${ev.id}"]`).click();
		await page.locator('#cf-ev-plus').click(); // 2 tickets
		await expect(page.locator('#cf-ev-qty')).toHaveText('2');
		await page.locator('#cf-ev-name').fill('Ticket Buyer');
		await page.locator('#cf-ev-email').fill(uniqueEmail('ui.event'));
		await page.locator('[data-ev-gateway="stripe"]').click();
		await expect(page.locator('#cf-confirm-ev-btn')).toContainText('50.00');
		await page.locator('#cf-confirm-ev-btn').click();

		await page.waitForURL(/127\.0\.0\.1:4242\/stripe\/checkout\//);
		await page.getByTestId('stripe-pay').click();
		await page.waitForURL(/cf_payment_result=paid/);
		await expect(page.locator('[data-ticket-status]')).toHaveAttribute('data-ticket-status', 'confirmed');

		const after = (await get('/admin/events', { admin: true })).body.events.find((e) => Number(e.id) === Number(ev.id));
		expect(Number(after.booked_count)).toBe(2);
		const attendee = after.attendees.find((a) => a.attendee_name === 'Ticket Buyer');
		expect(attendee.status).toBe('confirmed');
		expect(Number(attendee.paid_amount)).toBe(50);
		expect(errors).toEqual([]);

		expect((await api('DELETE', `/admin/events?id=${ev.id}`, undefined, { admin: true })).status).toBe(200);
	});
});

test.describe('Customer portal (browser)', () => {
	test('look up, reschedule and cancel a booking', async ({ page }) => {
		const errors = watchErrors(page);
		page.on('dialog', (d) => d.accept());
		const email = uniqueEmail('ui.portal');
		const res = await book({ customer: { first_name: 'Portal', last_name: 'User', email } });
		expect(res.status).toBe(200);
		const code = res.body.booking_code;
		const before = res.body.booking_date + ' ' + res.body.start_time_24;

		await page.goto(PAGES.manage);
		await page.locator('#cf-p-email').fill(email);
		await page.locator('#cf-p-code').fill(code);
		await page.locator('#cf-p-lookup-btn').click();
		const card = page.locator(`[data-appt="${code}"]`);
		await expect(card).toBeVisible();
		await expect(card.getByTestId('cf-portal-status')).toHaveText(/confirmed/i);

		// Reschedule to another free slot a few days later.
		const daysOut = Math.ceil((Date.parse(res.body.booking_date + 'T00:00:00') - Date.now()) / 86400000);
		const target = await findSlot({ serviceId: res.body.service_id, employeeId: res.body.employee_id, minDays: daysOut + 1 });
		expect(target.date > res.body.booking_date).toBe(true);
		await card.locator('[data-resched-open]').click();
		const dateInput = card.locator('[data-rs-date]');
		await dateInput.fill(target.date);
		await dateInput.dispatchEvent('change');
		await card.locator('[data-rs-slot]').first().click();
		await card.locator('[data-rs-confirm]').click();
		await expect(page.getByRole('status').filter({ hasText: /reschedul/i })).toBeVisible();
		const moved = sql(`SELECT CONCAT(booking_date,' ',LEFT(start_time,5)) FROM wp_cf_appointments WHERE booking_code='${code}'`);
		expect(moved).not.toBe(before);
		expect(moved.startsWith(target.date)).toBe(true);

		// Cancel.
		await page.locator(`[data-appt="${code}"] [data-cancel]`).click();
		await expect(page.locator(`[data-appt="${code}"]`).getByTestId('cf-portal-status')).toHaveText(/cancel/i);
		expect(bookingRow(code).status).toBe('cancelled');
		expect(errors).toEqual([]);
	});

	test('the private link from the email opens the booking directly', async ({ page }) => {
		const errors = watchErrors(page);
		const res = await book();
		await page.goto(`${PAGES.manage}&cf_manage=${res.body.manage_token}`);
		await expect(page.locator(`[data-appt="${res.body.booking_code}"]`)).toBeVisible();
		expect(errors).toEqual([]);
	});

	test('wrong code shows an error and reveals nothing', async ({ page }) => {
		await page.goto(PAGES.manage);
		await page.locator('#cf-p-email').fill('nobody@example.test');
		await page.locator('#cf-p-code').fill('CF-000000');
		await page.locator('#cf-p-lookup-btn').click();
		await expect(page.getByRole('alert')).toBeVisible();
		await expect(page.locator('[data-appt]')).toHaveCount(0);
	});
});

test.describe('Staff portal (browser)', () => {
	test('private link shows the staff schedule and records outcomes', async ({ page }) => {
		const errors = watchErrors(page);
		const employees = (await get('/admin/employees', { admin: true })).body.employees;
		const emp = employees.find((e) => e.portal_link);
		expect(emp, 'an employee with a portal link').toBeTruthy();
		const res = await book({ employee_id: Number(emp.id) });
		expect(res.status).toBe(200);
		expect(Number(res.body.employee_id)).toBe(Number(emp.id));

		await page.goto(emp.portal_link);
		const appt = page.locator(`[data-staff-appt="${res.body.id}"]`);
		await expect(appt).toBeVisible();
		await appt.locator('[data-staff-status="completed"]').click();
		await expect(appt.locator('[data-staff-status="confirmed"]')).toBeVisible(); // "Undo" appears
		expect(bookingRow(res.body.booking_code).status).toBe('completed');
		expect(errors).toEqual([]);
	});

	test('without a link or login the schedule stays private', async ({ page }) => {
		await page.goto(PAGES.staff);
		await expect(page.getByRole('alert')).toBeVisible();
		await expect(page.locator('[data-staff-appt]')).toHaveCount(0);
	});

	test('a forged token is rejected', async ({ page }) => {
		await page.goto(`${PAGES.staff}&cf_staff=1.forged`);
		await expect(page.getByRole('alert')).toBeVisible();
		await expect(page.locator('[data-staff-appt]')).toHaveCount(0);
	});
});
