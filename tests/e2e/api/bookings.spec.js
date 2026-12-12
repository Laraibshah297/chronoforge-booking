// Booking engine, security, portals and events through the REST API.
import { test, expect } from '@playwright/test';
import {
	api, BASE, book, bookingRow, paymentRow, get, post, sql, findSlot, uniqueEmail, payStripe, resultOf,
	clearMailLog, mailLog, fakeState,
} from '../helpers.js';

test.describe('Security', () => {
	test('the old payment simulation endpoint is gone', async () => {
		const res = await post('/payments/simulate-complete', { booking_code: 'CF-100241', gateway: 'stripe' });
		expect(res.status).toBe(404);
	});

	test('staff portal requires a portal token or login', async () => {
		expect((await post('/portal/staff', {})).status).toBe(401);
		expect((await post('/portal/staff/status', { appointment_id: 1, status: 'cancelled' })).status).toBe(401);
		expect((await post('/portal/staff', { token: 'a'.repeat(32) })).status).toBe(403);
	});

	test('admin endpoints require an administrator', async () => {
		for (const path of ['/admin/settings', '/admin/dashboard', '/admin/appointments', '/admin/customers', '/admin/payments', '/admin/employees']) {
			expect((await get(path)).status, path).toBe(401);
		}
		expect((await post('/admin/settings', { stripe_secret_key: 'sk_test_x' })).status).toBe(401);
	});

	test('public catalog exposes no secrets or staff tokens', async () => {
		const res = await get('/catalog');
		const text = JSON.stringify(res.body);
		for (const needle of ['sk_test_', 'whsec_', 'e2e_secret', 'portal_token', 'paypal_client_secret', 'gemini_api_key']) {
			expect(text).not.toContain(needle);
		}
		expect(res.body.settings.gateways).toEqual(['stripe', 'paypal', 'onsite']);
	});

	test('admin settings mask secrets and keep them on re-save', async () => {
		const res = await get('/admin/settings', { admin: true });
		expect(res.status).toBe(200);
		expect(res.body.settings.stripe_secret_key).toMatch(/^•+1234$/);
		expect(res.body.settings.paypal_client_secret).not.toContain('e2e_secret');
		expect(res.body.webhooks.stripe).toContain('webhooks/stripe');

		const save = await post('/admin/settings', { stripe_secret_key: res.body.settings.stripe_secret_key }, { admin: true });
		expect(save.status).toBe(200);
		expect(save.body.gateways.stripe).toBe(true);
		const test_ = await post('/admin/payments/test', { gateway: 'stripe' }, { admin: true });
		expect(test_.body.ok).toBe(true);
	});

	test('settings validation rejects wrong key types', async () => {
		const pk = await post('/admin/settings', { stripe_secret_key: 'pk_test_abc' }, { admin: true });
		expect(pk.status).toBe(400);
		const wh = await post('/admin/settings', { stripe_webhook_secret: 'nope' }, { admin: true });
		expect(wh.status).toBe(400);
		const cur = await post('/admin/settings', { currency: 'US' }, { admin: true });
		expect(cur.status).toBe(400);
	});

	test('connection test reports bad PayPal credentials', async () => {
		await post('/admin/settings', { paypal_client_secret: 'wrong' }, { admin: true });
		const bad = await post('/admin/payments/test', { gateway: 'paypal' }, { admin: true });
		expect(bad.body.ok).toBe(false);
		await post('/admin/settings', { paypal_client_secret: 'e2e_secret' }, { admin: true });
		const good = await post('/admin/payments/test', { gateway: 'paypal' }, { admin: true });
		expect(good.body.ok).toBe(true);
	});

	test('disabled gateways cannot be used', async () => {
		await post('/admin/settings', { paypal_enabled: 0 }, { admin: true });
		try {
			expect((await get('/catalog')).body.settings.gateways).not.toContain('paypal');
			const res = await book({ payment_method: 'paypal' });
			expect(res.status).toBe(400);
		} finally {
			await post('/admin/settings', { paypal_enabled: 1 }, { admin: true });
		}
	});
});

test.describe('Booking engine', () => {
	test('pay-at-venue booking is confirmed immediately and emails are sent', async () => {
		clearMailLog();
		const res = await book({ payment_method: 'onsite' });
		expect(res.status).toBe(200);
		expect(res.body.status).toBe('confirmed');
		expect(res.body.payment_session.mode).toBe('onsite');
		expect(res.body.manage_token).toMatch(/^[a-f0-9]{32}$/);
		const mails = mailLog();
		expect(mails.some((m) => m.subject.includes('Booking Confirmed') && m.subject.includes(res.body.booking_code))).toBe(true);
		expect(mails.some((m) => m.subject.includes('New booking') && m.subject.includes(res.body.booking_code))).toBe(true);
	});

	test('required fields are enforced', async () => {
		expect((await book({ custom_fields: {} })).body.code).toBe('cf_custom_field_required');
		expect((await book({ customer: { first_name: 'X', email: 'not-an-email' } })).status).toBe(400);
		const past = await book({ booking_date: '2020-01-06', start_time: '10:00', employee_id: 1 });
		expect(past.status).toBeGreaterThanOrEqual(400);
	});

	test('a time outside working hours is rejected', async () => {
		const { date, slot } = await findSlot({ serviceId: 1 });
		const res = await book({ booking_date: date, start_time: '03:00', employee_id: slot.employee_id });
		expect(res.status).toBe(409);
	});

	test('prices are computed on the server, not trusted from the client', async () => {
		const res = await book({ payment_method: 'stripe', total_amount: 1, pricing: { due_now: 1 } });
		expect(res.body.pricing.total_amount).toBe(150);
		const session = (await fakeState()).sessions.find((s) => s.id === res.body.payment_session.order_id);
		expect(session.amount_total).toBe(15000);
	});

	test('extras and guests are priced and inactive extras ignored', async () => {
		const svc = (await get('/catalog')).body.services.find((s) => Number(s.id) === 2);
		const extra = svc.extras[0];
		const { date, slot } = await findSlot({ serviceId: 2, persons: 2 });
		const res = await book({ service_id: 2, booking_date: date, start_time: slot.time, employee_id: slot.employee_id, persons: 2, extras: [{ id: Number(extra.id), quantity: 1 }, { id: 99999, quantity: 3 }] });
		expect(res.status).toBe(200);
		expect(res.body.pricing.total_amount).toBeCloseTo(Number(svc.price) * 2 + Number(extra.price), 2);
	});

	test('a capacity-1 slot cannot be double booked, even with concurrent requests', async () => {
		const { date, slot } = await findSlot({ serviceId: 3 });
		const attempts = await Promise.all(
			[0, 1, 2, 3].map(() => book({ service_id: 3, booking_date: date, start_time: slot.time, employee_id: slot.employee_id }))
		);
		const ok = attempts.filter((r) => r.status === 200);
		expect(ok.length).toBe(1);
		attempts.filter((r) => r.status !== 200).forEach((r) => expect(r.body.code).toBe('cf_slot_taken'));
	});

	test('coupons: valid discount applied, invalid rejected, usage counted', async () => {
		const create = await post('/admin/coupons', { code: 'E2E10', discount_type: 'fixed', discount_value: 10, max_uses: 50, status: 'active' }, { admin: true });
		expect(create.status).toBe(200);
		const before = Number(sql("SELECT used_count FROM wp_cf_coupons WHERE code='E2E10'"));

		const v = await post('/coupons/validate', { code: 'e2e10', subtotal: 150 });
		expect(v.body.valid).toBe(true);
		const res = await book({ coupon_code: 'E2E10' });
		expect(res.body.pricing.discount_amount).toBe(10);
		expect(res.body.pricing.total_amount).toBe(140);
		expect(Number(sql("SELECT used_count FROM wp_cf_coupons WHERE code='E2E10'"))).toBe(before + 1);

		// Re-saving the coupon keeps its usage count.
		await post('/admin/coupons', { code: 'E2E10', discount_type: 'fixed', discount_value: 10, max_uses: 50, status: 'active' }, { admin: true });
		expect(Number(sql("SELECT used_count FROM wp_cf_coupons WHERE code='E2E10'"))).toBe(before + 1);

		expect((await book({ coupon_code: 'NOPE-NOT-REAL' })).status).toBe(400);
	});

	test('a 100% coupon makes the booking free and confirmed without a gateway', async () => {
		await post('/admin/coupons', { code: 'E2EFREE', discount_type: 'percentage', discount_value: 100, max_uses: 50, status: 'active' }, { admin: true });
		const res = await book({ coupon_code: 'E2EFREE', payment_method: 'stripe' });
		expect(res.status).toBe(200);
		expect(res.body.status).toBe('confirmed');
		expect(res.body.payment_session.mode).toBe('free');
	});

	test('recurring series: every session is availability-checked and paid together', async () => {
		const res = await book({ service_id: 1, payment_method: 'stripe', recurring: { enabled: true, frequency: 'weekly', count: 3 } });
		expect(res.status).toBe(200);
		expect(res.body.recurring_created + res.body.recurring_skipped.length).toBe(2);
		const group = sql(`SELECT recurring_group_id FROM wp_cf_appointments WHERE booking_code='${res.body.booking_code}'`);
		expect(group).toMatch(/^REC-/);
		const series = sql(`SELECT COUNT(*) FROM wp_cf_appointments WHERE recurring_group_id='${group}' AND status='pending'`);
		expect(Number(series)).toBe(1 + res.body.recurring_created);

		await payStripe(res.body.payment_session.checkout_url);
		const confirmed = sql(`SELECT COUNT(*) FROM wp_cf_appointments WHERE recurring_group_id='${group}' AND status='confirmed'`);
		expect(Number(confirmed)).toBe(1 + res.body.recurring_created);
	});
});

test.describe('Customer portal', () => {
	test('lookup needs both booking code and matching email', async () => {
		const b = (await book()).body;
		const email = sql(`SELECT c.email FROM wp_cf_appointments a JOIN wp_cf_customers c ON c.id=a.customer_id WHERE a.booking_code='${b.booking_code}'`);
		expect((await post('/portal/customer', { email })).status).toBe(400);
		expect((await post('/portal/customer', { email: 'someone.else@example.test', booking_code: b.booking_code })).status).toBe(404);
		const ok = await post('/portal/customer', { email: email.toUpperCase(), booking_code: b.booking_code.toLowerCase() });
		expect(ok.status).toBe(200);
		expect(ok.body.appointments[0].booking_code).toBe(b.booking_code);
		expect((await post('/portal/customer', { manage_token: b.manage_token })).body.appointments.length).toBeGreaterThan(0);
	});

	test('reschedule to an open slot, keeping price, and cancel', async () => {
		const first = await findSlot({ serviceId: 1, minDays: 3 });
		const b = (await book({ booking_date: first.date, start_time: first.slot.time, employee_id: first.slot.employee_id })).body;

		const target = await findSlot({ serviceId: 1, employeeId: first.slot.employee_id, minDays: 5 });
		const slots = await get(`/slots?service_id=1&date=${target.date}&employee_id=${first.slot.employee_id}&manage_token=${b.manage_token}`);
		const newTime = slots.body.slots[slots.body.slots.length - 1].time;

		const res = await post('/portal/customer/action', { manage_token: b.manage_token, action: 'reschedule', new_date: target.date, new_time: newTime });
		expect(res.status).toBe(200);
		const row = sql(`SELECT booking_date, LEFT(start_time,5), total_amount FROM wp_cf_appointments WHERE booking_code='${b.booking_code}'`).split('\t');
		expect(row[0]).toBe(target.date);
		expect(row[1]).toBe(newTime);
		expect(Number(row[2])).toBe(b.total_amount);

		const bad = await post('/portal/customer/action', { manage_token: b.manage_token, action: 'reschedule', new_date: target.date, new_time: '03:00' });
		expect(bad.status).toBe(409);

		const cancel = await post('/portal/customer/action', { manage_token: b.manage_token, action: 'cancel' });
		expect(cancel.status).toBe(200);
		expect(bookingRow(b.booking_code).status).toBe('cancelled');
	});

	test('changes inside the notice window are refused', async () => {
		const b = (await book()).body;
		await post('/admin/settings', { min_Cancel_notice_hours: 2000 }, { admin: true });
		try {
			const res = await post('/portal/customer/action', { manage_token: b.manage_token, action: 'cancel' });
			expect(res.status).toBe(409);
			expect(bookingRow(b.booking_code).status).toBe('confirmed');
		} finally {
			await post('/admin/settings', { min_Cancel_notice_hours: 12 }, { admin: true });
		}
	});

	test('an unpaid hold can always be released by its owner', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		const res = await post('/portal/customer/action', { manage_token: b.manage_token, action: 'cancel' });
		expect(res.status).toBe(200);
		expect(bookingRow(b.booking_code).status).toBe('cancelled');
		expect(paymentRow(b.booking_code).status).not.toBe('pending');
	});

	test('a bogus manage token is refused', async () => {
		expect((await post('/portal/customer/action', { manage_token: 'f'.repeat(32), action: 'cancel' })).status).toBe(403);
	});
});

test.describe('Staff portal', () => {
	test('a staff member sees and updates only their own appointments', async () => {
		const emps = (await get('/admin/employees', { admin: true })).body;
		const list = Array.isArray(emps) ? emps : emps.employees;
		const sarah = list.find((e) => Number(e.id) === 1);
		const marcus = list.find((e) => Number(e.id) === 2);
		expect(sarah.portal_link).toContain('cf_staff=');
		const tokenOf = (e) => new URL(e.portal_link).searchParams.get('cf_staff');

		const mine = (await book({ ...(await (async () => { const f = await findSlot({ serviceId: 1, employeeId: 1 }); return { booking_date: f.date, start_time: f.slot.time, employee_id: 1 }; })()) })).body;
		const view = await post('/portal/staff', { token: tokenOf(sarah) });
		expect(view.status).toBe(200);
		expect(view.body.employee.id).toBe(1);
		const appt = view.body.appointments.find((a) => a.booking_code === mine.booking_code);
		expect(appt).toBeTruthy();
		expect(JSON.stringify(view.body)).not.toContain('portal_token');

		const notHers = await post('/portal/staff/status', { token: tokenOf(marcus), appointment_id: Number(appt.id), status: 'completed' });
		expect(notHers.status).toBe(404);
		const cancelAttempt = await post('/portal/staff/status', { token: tokenOf(sarah), appointment_id: Number(appt.id), status: 'cancelled' });
		expect(cancelAttempt.status).toBe(400);

		const done = await post('/portal/staff/status', { token: tokenOf(sarah), appointment_id: Number(appt.id), status: 'no_show' });
		expect(done.status).toBe(200);
		expect(bookingRow(mine.booking_code).status).toBe('no_show');
	});
});

test.describe('Events', () => {
	test('pay at venue reserves seats atomically and never oversells', async () => {
		const create = await post('/admin/events', {
			title: 'E2E Tiny Workshop', event_date: new Date(Date.now() + 10 * 86400000).toISOString().slice(0, 10),
			start_time: '10:00', end_time: '11:00', price: 20, max_capacity: 3, status: 'open',
		}, { admin: true });
		expect(create.status).toBe(200);
		const id = create.body.id || create.body.event_id;

		const attempts = await Promise.all([1, 2, 3, 4].map((i) => post('/events/book', { event_id: id, tickets: 1, name: 'Seat ' + i, email: uniqueEmail('seat'), payment_method: 'onsite' })));
		expect(attempts.filter((r) => r.status === 200).length).toBe(3);
		expect(attempts.filter((r) => r.status === 409).length).toBe(1);
		expect(sql(`SELECT status FROM wp_cf_events WHERE id=${Number(id)}`)).toBe('sold_out');
		const ticket = attempts.find((r) => r.status === 200).body;
		expect(ticket.status).toBe('confirmed');
		expect(ticket.ticket_code).toMatch(/^EV-/);
	});

	test('Stripe ticket purchase confirms only after payment; unpaid hold releases seats', async () => {
		const created = await post('/admin/events', {
			title: 'E2E Paid Workshop', event_date: new Date(Date.now() + 12 * 86400000).toISOString().slice(0, 10),
			start_time: '10:00:00', end_time: '11:00:00', price: 40, max_capacity: 10,
		}, { admin: true });
		expect(created.status).toBe(200);
		const ev = (await get('/events')).body.events.find((e) => Number(e.id) === Number(created.body.id));
		expect(ev.status).toBe('open');
		const seatsBefore = Number(sql(`SELECT booked_count FROM wp_cf_events WHERE id=${Number(ev.id)}`));

		const res = await post('/events/book', { event_id: Number(ev.id), tickets: 2, name: 'Ticket Buyer', email: uniqueEmail('ev'), payment_method: 'stripe', return_url: BASE + '/?page_id=6' });
		expect(res.status).toBe(200);
		expect(res.body.status).toBe('pending');
		expect(Number(sql(`SELECT booked_count FROM wp_cf_events WHERE id=${Number(ev.id)}`))).toBe(seatsBefore + 2);
		const session = (await fakeState()).sessions.find((s) => s.id === res.body.payment_session.order_id);
		expect(session.amount_total).toBe(Math.round(Number(ev.price) * 2 * 100));

		expect(resultOf(await payStripe(res.body.payment_session.checkout_url)).result).toBe('paid');
		const st = await post('/bookings/status', { manage_token: res.body.manage_token });
		expect(st.body.type).toBe('event');
		expect(st.body.status).toBe('confirmed');
		expect(st.body.paid_amount).toBe(Number(ev.price) * 2);

		// Unpaid hold, then expiry gives the seats back.
		const held = await post('/events/book', { event_id: Number(ev.id), tickets: 1, name: 'No Pay', email: uniqueEmail('ev'), payment_method: 'paypal', return_url: BASE + '/?page_id=6' });
		const afterHold = Number(sql(`SELECT booked_count FROM wp_cf_events WHERE id=${Number(ev.id)}`));
		sql(`UPDATE wp_cf_event_bookings SET hold_expires_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE ticket_code='${held.body.ticket_code}'`);
		await get('/events');
		expect(Number(sql(`SELECT booked_count FROM wp_cf_events WHERE id=${Number(ev.id)}`))).toBe(afterHold - 1);
		expect(sql(`SELECT status FROM wp_cf_event_bookings WHERE ticket_code='${held.body.ticket_code}'`)).toBe('cancelled');
		expect((await api('DELETE', `/admin/events?id=${ev.id}`, undefined, { admin: true })).status).toBe(200);
		expect((await get('/events')).body.events.some((e) => Number(e.id) === Number(ev.id))).toBe(false);
	});

	test('admin sees attendees for an event', async () => {
		const res = await get('/admin/events', { admin: true });
		expect(res.status).toBe(200);
		const list = Array.isArray(res.body) ? res.body : res.body.events;
		expect(list.some((e) => Array.isArray(e.attendees))).toBe(true);
	});
});

test.describe('Waitlist', () => {
	test('validates and records waitlist entries', async () => {
		expect((await post('/waitlist', { service_id: 1, name: '', email: 'x' })).status).toBe(400);
		const ok = await post('/waitlist', { service_id: 1, desired_date: new Date(Date.now() + 86400000).toISOString().slice(0, 10), name: 'Wait Lister', email: uniqueEmail('wl') });
		expect(ok.status).toBe(200);
		expect(ok.body.waitlist_id).toBeGreaterThan(0);
	});
});
