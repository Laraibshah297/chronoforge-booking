// Launch-readiness features: offline gateways, scheduling rules, days off, rate limits, roles, emails.
import { test, expect } from '@playwright/test';
import { book, bookingRow, paymentRow, get, post, api, findSlot, clearMailLog, mailLog, wp, BASE } from '../helpers.js';

const BANK_DETAILS = 'Account: ChronoForge Studio\nIBAN: GB00TEST12345678';

async function settings(values) {
	const res = await post('/admin/settings', values, { admin: true });
	expect(res.status, JSON.stringify(res.body)).toBe(200);
	return res.body;
}

test.describe('Setup', () => {
	test('demo data can only be loaded into an empty site', async () => {
		const res = await post('/admin/demo', {}, { admin: true });
		expect(res.status).toBe(409);
		expect((await post('/admin/demo', {})).status).toBe(401);
	});

	test('a Booking Manager runs bookings but cannot see payment settings', async () => {
		const login = `manager${Date.now()}`;
		wp('user', 'create', login, `${login}@example.test`, '--role=chronoforge_manager');
		const pass = wp('user', 'application-password', 'create', login, 'e2e', '--porcelain');
		const auth = { Authorization: 'Basic ' + Buffer.from(`${login}:${pass}`).toString('base64') };
		try {
			expect((await api('GET', '/admin/dashboard', undefined, { headers: auth })).status).toBe(200);
			expect((await api('GET', '/admin/appointments', undefined, { headers: auth })).status).toBe(200);
			expect((await api('GET', '/admin/settings', undefined, { headers: auth })).status).toBe(403);
			expect((await api('POST', '/admin/settings', { stripe_secret_key: 'sk_test_x' }, { headers: auth })).status).toBe(403);
			expect((await api('POST', '/admin/payments/test', { gateway: 'stripe' }, { headers: auth })).status).toBe(403);
		} finally {
			wp('user', 'delete', login, '--yes');
		}
	});
});

test.describe('Bank transfer gateway', () => {
	test.afterAll(async () => {
		await settings({ bank_enabled: 0 });
	});

	test('is offered only when enabled with bank details', async () => {
		await settings({ bank_enabled: 1, bank_instructions: '' });
		expect((await get('/catalog')).body.settings.gateways).not.toContain('bank');
		await settings({ bank_enabled: 1, bank_instructions: BANK_DETAILS, bank_title: 'Bank transfer' });
		const cat = await get('/catalog');
		expect(cat.body.settings.gateways).toContain('bank');
		const bank = cat.body.settings.gateway_details.find((g) => g.id === 'bank');
		expect(bank).toMatchObject({ title: 'Bank transfer', online: false, icon: 'bank' });
	});

	test('confirms the booking with payment pending, shows and emails the instructions, then marks paid', async () => {
		await settings({ bank_enabled: 1, bank_instructions: BANK_DETAILS });
		clearMailLog();
		const res = await book({ payment_method: 'bank', service_id: 4 });
		expect(res.status, JSON.stringify(res.body)).toBe(200);
		const code = res.body.booking_code;
		expect(res.body.status).toBe('confirmed');
		expect(res.body.payment_status).toBe('pending');
		expect(res.body.payment_session.instructions).toContain(code);
		expect(res.body.payment_session.instructions).toContain('GB00TEST12345678');
		expect(res.body.payment_instructions).toContain('GB00TEST12345678');

		const mail = mailLog().find((m) => m.subject.includes('Booking Confirmed') && m.subject.includes(code));
		expect(mail).toBeTruthy();
		expect(mail.html).toBe(true);
		expect(mail.body).toContain('GB00TEST12345678');
		expect(mail.attachments).toEqual([`${code}.ics`]);

		const mark = await post('/admin/appointments/status', { id: res.body.appointment_id, payment_status: 'paid' }, { admin: true });
		expect(mark.status).toBe(200);
		expect(bookingRow(code).payment_status).toBe('paid');
		expect(paymentRow(code).gateway).toBe('bank');
	});

	test('cannot be used while disabled', async () => {
		await settings({ bank_enabled: 0 });
		const res = await book({ payment_method: 'bank' });
		expect(res.status).toBe(400);
	});
});

test.describe('Scheduling rules', () => {
	test.afterAll(async () => {
		await settings({ min_lead_minutes: 30, max_advance_days: 90 });
	});

	test('the booking window hides dates too far ahead', async () => {
		const far = new Date(Date.now() + 20 * 86400000).toISOString().slice(0, 10);
		await settings({ max_advance_days: 90 });
		const before = await findSlot({ serviceId: 4, minDays: 20 });
		expect(before.date).toBeTruthy();
		await settings({ max_advance_days: 5 });
		expect((await get(`/slots?service_id=4&date=${before.date}`)).body.slots).toEqual([]);
		expect((await get('/catalog')).body.settings.max_advance_days).toBe(5);
		const month = far.slice(0, 7);
		const days = (await get(`/availability/month?service_id=4&month=${month}`)).body.days;
		expect(Object.keys(days).every((d) => d <= new Date(Date.now() + 6 * 86400000).toISOString().slice(0, 10))).toBe(true);
	});

	test('minimum notice blocks times that are too soon', async () => {
		await settings({ max_advance_days: 90, min_lead_minutes: 0 });
		const soon = await findSlot({ serviceId: 4, minDays: 1 });
		await settings({ min_lead_minutes: 60 * 24 * 30 });
		expect((await get(`/slots?service_id=4&date=${soon.date}`)).body.slots).toEqual([]);
		const res = await book({ service_id: 4, booking_date: soon.date, start_time: soon.slot.time, employee_id: soon.slot.employee_id });
		expect(res.status).toBe(409);
	});
});

test.describe('Days off', () => {
	test('a company holiday closes the day for everyone and shows in the public settings', async () => {
		const { date } = await findSlot({ serviceId: 4, minDays: 3 });
		const add = await post('/admin/days-off', { employee_id: 0, date_from: date, note: 'E2E holiday' }, { admin: true });
		expect(add.status).toBe(200);
		try {
			expect((await get(`/slots?service_id=4&date=${date}`)).body.slots).toEqual([]);
			const days = (await get(`/availability/month?service_id=4&month=${date.slice(0, 7)}`)).body.days;
			expect(days[date]).toBeUndefined();
			expect((await get('/catalog')).body.settings.days_off).toContain(date);
		} finally {
			await api('DELETE', `/admin/days-off?id=${add.body.id}`, undefined, { admin: true });
		}
		expect((await get(`/slots?service_id=4&date=${date}`)).body.slots.length).toBeGreaterThan(0);
	});

	test('staff time off removes only that person', async () => {
		const { date, slots } = await findSlot({ serviceId: 4, minDays: 4 });
		const empId = slots[0].employee_id;
		const add = await post('/admin/days-off', { employee_id: empId, date_from: date, date_to: date }, { admin: true });
		try {
			expect((await get(`/slots?service_id=4&date=${date}&employee_id=${empId}`)).body.slots).toEqual([]);
		} finally {
			await api('DELETE', `/admin/days-off?id=${add.body.id}`, undefined, { admin: true });
		}
	});

	test('rejects an end date before the start date', async () => {
		const res = await post('/admin/days-off', { date_from: '2030-05-10', date_to: '2030-05-01' }, { admin: true });
		expect(res.status).toBe(400);
	});
});

test.describe('Staff schedules', () => {
	test('per-day hours and service assignment are saved and used for slots', async () => {
		const list = (await get('/admin/employees', { admin: true })).body;
		const emp = list.employees[0];
		const original = emp.schedules.map((r) => ({ ...r }));
		const originalServices = emp.service_ids;
		const { date } = await findSlot({ serviceId: 4, employeeId: emp.id, minDays: 2 });
		const isoDay = ((new Date(date + 'T12:00:00Z').getUTCDay() + 6) % 7) + 1;
		const schedules = original.map((r) => (Number(r.day_of_week) === isoDay ? { ...r, is_working: 0 } : r));
		const save = await post('/admin/employees', { id: emp.id, first_name: emp.first_name, last_name: emp.last_name, email: emp.email, title: emp.title, schedules, service_ids: originalServices }, { admin: true });
		expect(save.status, JSON.stringify(save.body)).toBe(200);
		try {
			expect((await get(`/slots?service_id=4&date=${date}&employee_id=${emp.id}`)).body.slots).toEqual([]);
			const bad = await post('/admin/employees', { id: emp.id, first_name: emp.first_name, email: emp.email, schedules: [{ day_of_week: 1, is_working: 1, start_time: '17:00', end_time: '09:00' }] }, { admin: true });
			expect(bad.status).toBe(400);
		} finally {
			await post('/admin/employees', { id: emp.id, first_name: emp.first_name, last_name: emp.last_name, email: emp.email, title: emp.title, schedules: original, service_ids: originalServices }, { admin: true });
		}
		expect((await get(`/slots?service_id=4&date=${date}&employee_id=${emp.id}`)).body.slots.length).toBeGreaterThan(0);
	});
});

test.describe('Abuse protection', () => {
	test.afterAll(async () => {
		await settings({ rate_limit_per_hour: 0 });
	});

	test('public write endpoints are rate limited per visitor', async () => {
		await settings({ rate_limit_per_hour: 2 });
		wp('transient', 'delete', '--all');
		const statuses = [];
		for (let i = 0; i < 3; i++) {
			statuses.push((await post('/waitlist', { service_id: 4, desired_date: '2030-01-01', name: '', email: 'bad' })).status);
		}
		expect(statuses.slice(0, 2).every((s) => s !== 429)).toBe(true);
		expect(statuses[2]).toBe(429);
		// Back-office users are never throttled.
		expect((await post('/coupons/validate', { code: 'WELCOME20', subtotal: 100 }, { admin: true })).status).toBe(200);
	});
});

test.describe('Email templates', () => {
	test.afterAll(async () => {
		await settings({ email_templates: {} });
	});

	test('the owner can edit or switch off a template', async () => {
		const cur = (await get('/admin/settings', { admin: true })).body;
		expect(Object.keys(cur.email_templates)).toContain('customer_confirmed');
		await settings({ email_templates: { customer_confirmed: { enabled: 1, subject: 'Thanks {first_name}! Code {booking_code}', body: 'See you on {date}. {booking_details}' } } });
		clearMailLog();
		const res = await book({ service_id: 4 });
		const code = res.body.booking_code;
		const mail = mailLog().find((m) => m.subject === `Thanks E2E! Code ${code}`);
		expect(mail).toBeTruthy();
		expect(mail.body).toContain(code);

		await settings({ email_templates: { customer_confirmed: { enabled: 0 } } });
		clearMailLog();
		const res2 = await book({ service_id: 4 });
		expect(mailLog().some((m) => m.subject.includes(res2.body.booking_code) && !m.subject.includes('New booking'))).toBe(false);
	});
});
